-- Run once per Supabase project (SQL editor or `supabase db push`).
-- Buckets are private; Laravel serves assets through signed URLs.
insert into storage.buckets (id, name, public)
values
    ('signs', 'signs', false),
    ('models', 'models', false)
on conflict (id) do nothing;
