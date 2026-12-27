<?php

namespace App\Http\Controllers\Teach;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\ClassRoom;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassExportController extends Controller
{
    public function __invoke(Request $request, ClassRoom $class, string $format)
    {
        $user = $request->user();
        abort_unless(
            $user !== null && ($user->isAdmin() || ($user->role === Role::Teacher && $class->teacher_id === $user->id)),
            403,
        );
        abort_unless(in_array($format, ['csv', 'json'], true), 404);

        $rows = Attempt::query()
            ->whereIn('user_id', $class->members()->pluck('student_id'))
            ->where('status', 'completed')
            ->with(['user:id,name,email', 'module:id,title'])
            ->orderBy('completed_at')
            ->get()
            ->map(fn (Attempt $attempt) => [
                'student_name' => $attempt->user?->name,
                'student_email' => $attempt->user?->email,
                'module' => $attempt->module?->title,
                'score' => $attempt->score,
                'passed' => (bool) $attempt->passed,
                'model_version' => $attempt->model_version,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'completed_at' => $attempt->completed_at?->toIso8601String(),
            ]);

        if ($format === 'json') {
            return response()->json([
                'class' => $class->only(['id', 'name', 'code']),
                'generated_at' => now()->toIso8601String(),
                'attempts' => $rows,
            ]);
        }

        $filename = 'class-'.strtolower($class->code).'-attempts.csv';

        return new StreamedResponse(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['student_name', 'student_email', 'module', 'score', 'passed', 'model_version', 'started_at', 'completed_at']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    self::escapeFormula($row['student_name']),
                    self::escapeFormula($row['student_email']),
                    self::escapeFormula($row['module']),
                    $row['score'],
                    $row['passed'] ? 'true' : 'false',
                    self::escapeFormula($row['model_version']),
                    $row['started_at'],
                    $row['completed_at'],
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** Prefix a quote so spreadsheet apps treat user-supplied cells as text, not formulas. */
    private static function escapeFormula(?string $value): ?string
    {
        if ($value === null || ! preg_match('/^[=+\-@\t\r]/', $value)) {
            return $value;
        }

        return "'".$value;
    }
}
