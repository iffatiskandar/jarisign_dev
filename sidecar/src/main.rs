//! JariSign inference sidecar (Rust + axum + ort).
//!
//! Routes:
//!   GET  /health          public liveness + loaded model keys
//!   POST /infer/static    bearer-authenticated 126-dim landmark -> top-3 static sign
//!   POST /infer/sequence  bearer-authenticated stub (v1.5; returns 501)
//!
//! Env:
//!   SIDECAR_TOKEN   required shared bearer token (same value as INFER_SIDECAR_TOKEN in Laravel)
//!   SIDECAR_BIND    bind address (default 127.0.0.1:8090)
//!   MODELS_DIR      directory holding registry.json + v1/... (default storage/app/models)
//!   ORT_DYLIB_PATH  path to onnxruntime library when built with load-dynamic

use std::{
    collections::HashMap,
    env,
    path::{Path, PathBuf},
    sync::Arc,
    time::Instant,
};

use axum::{
    Json, Router,
    extract::State,
    http::{HeaderMap, StatusCode, header::AUTHORIZATION},
    response::{IntoResponse, Response},
    routing::{get, post},
};
use ndarray::Array2;
use ort::{inputs, session::Session, value::TensorRef};
use serde::{Deserialize, Serialize};
use serde_json::{Value, json};
use tokio::sync::Mutex;

const FEATURE_DIM: usize = 126;

#[derive(Debug, Clone, Deserialize)]
struct RegistryEntry {
    id: String,
    task: String,
    file: String,
    temperature: f64,
    #[serde(default)]
    recommended_default: bool,
}

#[derive(Debug, Deserialize)]
struct RegistryFile {
    classes: Vec<String>,
    entries: Vec<RegistryEntry>,
}

impl RegistryFile {
    fn default_static(&self) -> Option<&RegistryEntry> {
        self.entries
            .iter()
            .find(|e| e.task == "static" && e.recommended_default)
            .or_else(|| self.entries.iter().find(|e| e.task == "static"))
    }
}

#[derive(Clone)]
struct AppState {
    token: Arc<String>,
    registry: Arc<RegistryFile>,
    sessions: Arc<Mutex<HashMap<String, Session>>>,
}

impl AppState {
    fn load(token: String, models_dir: &Path) -> Result<Self, String> {
        let registry_path = models_dir.join("registry.json");
        let registry: RegistryFile = serde_json::from_str(
            &std::fs::read_to_string(&registry_path)
                .map_err(|e| format!("cannot read {}: {e}", registry_path.display()))?,
        )
        .map_err(|e| format!("invalid registry.json: {e}"))?;

        let env = init_ort()?;
        let mut sessions = HashMap::new();

        for entry in registry.entries.iter().filter(|e| e.task == "static") {
            let path = models_dir.join(&entry.file);
            let mut session = Session::builder(&env)
                .map_err(|e| format!("session builder failed: {e}"))?
                .commit_from_file(&path)
                .map_err(|e| format!("cannot load {}: {e}", path.display()))?;
            warmup(&mut session).map_err(|e| format!("warmup failed for {}: {e}", entry.id))?;
            sessions.insert(entry.id.clone(), session);
        }

        Ok(Self {
            token: Arc::new(token),
            registry: Arc::new(registry),
            sessions: Arc::new(Mutex::new(sessions)),
        })
    }
}

fn init_ort() -> Result<ort::environment::Environment, String> {
    let result = match env::var("ORT_DYLIB_PATH") {
        Ok(path) if !path.is_empty() => ort::init_from(path)
            .map_err(|e| format!("cannot load ONNX Runtime from ORT_DYLIB_PATH: {e}"))?
            .with_name("bim-infer-sidecar")
            .build(),
        _ => ort::init().with_name("bim-infer-sidecar").build(),
    };

    result.map_err(|e| format!("cannot create ONNX Runtime environment: {e}"))
}

fn warmup(session: &mut Session) -> ort::Result<()> {
    let zero = Array2::<f32>::zeros((1, FEATURE_DIM));
    let feed = inputs!["landmarks" => TensorRef::from_array_view(zero.view())?];
    session.run(feed)?;
    Ok(())
}

fn run_inference(session: &mut Session, landmarks: &[f32]) -> ort::Result<Vec<f32>> {
    let input = Array2::from_shape_vec((1, FEATURE_DIM), landmarks.to_vec()).expect("126 features");
    let feed = inputs!["landmarks" => TensorRef::from_array_view(input.view())?];
    let outputs = session.run(feed)?;
    let logits = outputs["logits"].try_extract_array::<f32>()?;
    Ok(logits.iter().copied().collect())
}

#[derive(Debug, Deserialize)]
struct InferRequest {
    landmarks: Vec<f32>,
    #[serde(default)]
    model_key: Option<String>,
}

#[derive(Debug, Clone, Serialize)]
struct Prediction {
    label: String,
    p: f64,
}

#[derive(Debug, Serialize)]
struct InferResponse {
    model_key: String,
    top: Prediction,
    top3: Vec<Prediction>,
    latency_ms: f64,
}

fn api_error(status: StatusCode, message: &str) -> (StatusCode, Json<Value>) {
    (status, Json(json!({ "error": message })))
}

fn constant_time_eq(a: &[u8], b: &[u8]) -> bool {
    a.len() == b.len() && a.iter().zip(b).fold(0u8, |acc, (x, y)| acc | (x ^ y)) == 0
}

fn check_auth(headers: &HeaderMap, state: &AppState) -> Result<(), (StatusCode, Json<Value>)> {
    let provided = headers
        .get(AUTHORIZATION)
        .and_then(|value| value.to_str().ok())
        .and_then(|value| value.strip_prefix("Bearer "));
    match provided {
        Some(token) if !state.token.is_empty() && constant_time_eq(token.as_bytes(), state.token.as_bytes()) => Ok(()),
        _ => Err(api_error(StatusCode::UNAUTHORIZED, "invalid or missing bearer token")),
    }
}

fn rank(logits: &[f32], temperature: f64, classes: &[String]) -> Result<Vec<Prediction>, (StatusCode, Json<Value>)> {
    if logits.is_empty() || logits.len() != classes.len() {
        return Err(api_error(StatusCode::INTERNAL_SERVER_ERROR, "model output does not match class labels"));
    }
    let t = temperature.max(1e-6) as f32;
    let max = logits.iter().copied().fold(f32::NEG_INFINITY, f32::max);
    let exps: Vec<f32> = logits.iter().map(|v| ((v - max) / t).exp()).collect();
    let sum: f32 = exps.iter().sum::<f32>().max(f32::MIN_POSITIVE);

    let mut ranked: Vec<Prediction> = exps
        .iter()
        .enumerate()
        .map(|(i, e)| Prediction { label: classes[i].clone(), p: f64::from(e / sum) })
        .collect();
    ranked.sort_by(|a, b| b.p.total_cmp(&a.p));
    Ok(ranked)
}

async fn health(State(state): State<AppState>) -> Json<Value> {
    let models: Vec<&str> = state
        .registry
        .entries
        .iter()
        .filter(|e| e.task == "static")
        .map(|e| e.id.as_str())
        .collect();
    Json(json!({ "status": "ok", "models": models }))
}

async fn infer_static(
    State(state): State<AppState>,
    headers: HeaderMap,
    Json(request): Json<InferRequest>,
) -> Result<Json<InferResponse>, (StatusCode, Json<Value>)> {
    check_auth(&headers, &state)?;

    if request.landmarks.len() != FEATURE_DIM || request.landmarks.iter().any(|v| !v.is_finite()) {
        return Err(api_error(
            StatusCode::UNPROCESSABLE_ENTITY,
            "landmarks must contain 126 finite numbers",
        ));
    }

    let entry = match request.model_key.as_deref() {
        Some(key) => state
            .registry
            .entries
            .iter()
            .find(|e| e.task == "static" && e.id == key)
            .ok_or_else(|| api_error(StatusCode::NOT_FOUND, "unknown model_key"))?,
        None => state
            .registry
            .default_static()
            .ok_or_else(|| api_error(StatusCode::NOT_FOUND, "no static model registered"))?,
    };

    let started = Instant::now();
    let logits = {
        let mut sessions = state.sessions.lock().await;
        let session = sessions
            .get_mut(&entry.id)
            .ok_or_else(|| api_error(StatusCode::SERVICE_UNAVAILABLE, "model is not loaded"))?;
        run_inference(session, &request.landmarks)
            .map_err(|e| api_error(StatusCode::INTERNAL_SERVER_ERROR, &format!("inference failed: {e}")))?
    };
    let latency_ms = started.elapsed().as_secs_f64() * 1000.0;

    let ranked = rank(&logits, entry.temperature, &state.registry.classes)?;
    let top = ranked
        .first()
        .cloned()
        .ok_or_else(|| api_error(StatusCode::INTERNAL_SERVER_ERROR, "empty model output"))?;
    let top3 = ranked.into_iter().take(3).collect();

    Ok(Json(InferResponse { model_key: entry.id.clone(), top, top3, latency_ms }))
}

async fn infer_sequence(State(state): State<AppState>, headers: HeaderMap) -> Response {
    if let Err(error) = check_auth(&headers, &state) {
        return error.into_response();
    }
    api_error(StatusCode::NOT_IMPLEMENTED, "sequence inference is a v1.5 feature").into_response()
}

fn app(state: AppState) -> Router {
    Router::new()
        .route("/health", get(health))
        .route("/infer/static", post(infer_static))
        .route("/infer/sequence", post(infer_sequence))
        .with_state(state)
}

#[tokio::main]
async fn main() -> Result<(), Box<dyn std::error::Error>> {
    let token = env::var("SIDECAR_TOKEN").unwrap_or_default();
    if token.is_empty() {
        eprintln!("SIDECAR_TOKEN is required");
        std::process::exit(2);
    }

    let models_dir = PathBuf::from(env::var("MODELS_DIR").unwrap_or_else(|_| "storage/app/models".into()));
    let state = AppState::load(token, &models_dir).map_err(|e| format!("startup failed: {e}"))?;
    let bind = env::var("SIDECAR_BIND").unwrap_or_else(|_| "127.0.0.1:8090".into());
    let listener = tokio::net::TcpListener::bind(&bind).await?;
    eprintln!("bim-infer-sidecar listening on {bind} with {} model(s)", state.sessions.lock().await.len());
    axum::serve(listener, app(state)).await?;
    Ok(())
}

#[cfg(test)]
mod tests {
    use super::*;
    use axum::body::Body;
    use axum::http::Request;
    use std::sync::OnceLock;
    use tower::ServiceExt;

    fn state() -> AppState {
        static STATE: OnceLock<AppState> = OnceLock::new();
        STATE
            .get_or_init(|| {
                let models_dir = Path::new(env!("CARGO_MANIFEST_DIR")).join("../storage/app/models");
                AppState::load("test-token".into(), &models_dir).expect("load sidecar state (set ORT_DYLIB_PATH)")
            })
            .clone()
    }

    async fn send(request: Request<Body>) -> (StatusCode, Value) {
        let response = app(state()).oneshot(request).await.expect("response");
        let status = response.status();
        let bytes = axum::body::to_bytes(response.into_body(), usize::MAX).await.expect("body");
        let body = serde_json::from_slice(&bytes).unwrap_or(Value::Null);
        (status, body)
    }

    fn json_request(uri: &str, token: Option<&str>, body: Value) -> Request<Body> {
        let mut builder = Request::builder().method("POST").uri(uri).header("content-type", "application/json");
        if let Some(token) = token {
            builder = builder.header("authorization", format!("Bearer {token}"));
        }
        builder.body(Body::from(body.to_string())).unwrap()
    }

    #[tokio::test]
    async fn health_is_public_and_lists_models() {
        let (status, body) = send(Request::get("/health").body(Body::empty()).unwrap()).await;
        assert_eq!(status, StatusCode::OK);
        assert_eq!(body["status"], "ok");
        let models = body["models"].as_array().unwrap();
        assert_eq!(models.len(), 4);
        assert!(models.iter().any(|m| m == "static-mlp-int8-v1"));
    }

    #[tokio::test]
    async fn infer_requires_bearer_token() {
        let request = json_request("/infer/static", None, json!({ "landmarks": vec![0.0; FEATURE_DIM] }));
        let (status, _) = send(request).await;
        assert_eq!(status, StatusCode::UNAUTHORIZED);

        let request = json_request("/infer/static", Some("wrong"), json!({ "landmarks": vec![0.0; FEATURE_DIM] }));
        let (status, _) = send(request).await;
        assert_eq!(status, StatusCode::UNAUTHORIZED);
    }

    #[tokio::test]
    async fn infer_validates_feature_vector_and_model_key() {
        let bad_len = json_request("/infer/static", Some("test-token"), json!({ "landmarks": [0.0, 1.0] }));
        let (status, _) = send(bad_len).await;
        assert_eq!(status, StatusCode::UNPROCESSABLE_ENTITY);

        let unknown = json_request(
            "/infer/static",
            Some("test-token"),
            json!({ "landmarks": vec![0.0; FEATURE_DIM], "model_key": "nope" }),
        );
        let (status, _) = send(unknown).await;
        assert_eq!(status, StatusCode::NOT_FOUND);
    }

    #[tokio::test]
    async fn static_inference_returns_calibrated_top3_for_default_and_pinned_model() {
        let request = json_request("/infer/static", Some("test-token"), json!({ "landmarks": vec![0.0; FEATURE_DIM] }));
        let (status, body) = send(request).await;
        assert_eq!(status, StatusCode::OK, "body: {body}");
        assert_eq!(body["model_key"], "static-mlp-int8-v1");
        assert!(body["top"]["label"].is_string());
        let top3 = body["top3"].as_array().unwrap();
        assert_eq!(top3.len(), 3);
        let p_sum: f64 = top3.iter().map(|p| p["p"].as_f64().unwrap()).sum();
        assert!(p_sum > 0.0 && p_sum <= 1.0001, "probabilities: {p_sum}");
        assert!(top3[0]["p"].as_f64().unwrap() >= top3[1]["p"].as_f64().unwrap());
        assert!(body["latency_ms"].as_f64().unwrap() >= 0.0);

        let pinned = json_request(
            "/infer/static",
            Some("test-token"),
            json!({ "landmarks": vec![0.0; FEATURE_DIM], "model_key": "static-cnn-fp32-v1" }),
        );
        let (status, body) = send(pinned).await;
        assert_eq!(status, StatusCode::OK, "body: {body}");
        assert_eq!(body["model_key"], "static-cnn-fp32-v1");
    }

    #[tokio::test]
    async fn sequence_endpoint_is_authenticated_and_stubbed() {
        let unauth = json_request("/infer/sequence", None, json!({}));
        assert_eq!(send(unauth).await.0, StatusCode::UNAUTHORIZED);

        let auth = json_request("/infer/sequence", Some("test-token"), json!({}));
        let (status, body) = send(auth).await;
        assert_eq!(status, StatusCode::NOT_IMPLEMENTED);
        assert!(body["error"].as_str().unwrap().contains("v1.5"));
    }
}
