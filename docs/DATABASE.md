# Rancangan Database (Draf v0.2)

MySQL 8, InnoDB, utf8mb4. Uang = unsigned bigint (rupiah). Status = string yang dipetakan ke Enum PHP. `softDeletes` + `timestamps` pada tabel utama kecuali disebut lain.
**Aturan bisnis (biaya, diskon, kelayakan, tenggat, kuota) dikonfigurasi admin lewat tabel di bawah, bukan hardcode.** Lihat `DECISIONS.md`.

## Inti
- **tournaments**: name, slug, edition_year, venue, starts_on, ends_on, registration_mode (open|invite_only|hybrid), registration_opens_at, registration_closes_at, loi_deadline, roster_deadline, technical_meeting_at, status.
- **categories**: tournament_id, level (sd|smp|sma), gender (putra|putri), fee, quota, waitlist_enabled, waitlist_promotion (auto|manual), min_players, max_players (12), max_officials (3), min_birth_date, max_birth_date, max_teams_per_school, allow_loan_players, eligibility_strictness (block|warn).
- **category_prices** (pasca-MVP): category_id, label, amount, valid_from, valid_until, entry_path (nullable).

## Sekolah & undangan
- **schools**: name, level_flags, city, regency, province, region_group, achievement_notes, contact_name, phone, email. Unik: (name, city).
- **invitations**: tournament_id, school_id, letter_number, status (draft|sent|opened|confirmed|declined|expired), is_seeded, suggested_pot, sent_at, responded_at, token (unik, magic link).
- **invitation_logs**: invitation_id, user_id, channel (wa|phone|email|visit), note, followed_up_at.
- **message_templates**: key, channel, body (placeholder daftar putih).
- **document_templates**: key (loi_letter, invitation_letter, roster_pdf, dst.), title, body (placeholder daftar putih, bukan Blade), letterhead_path, signature_path, signer_name, signer_title, is_active.

## Pengguna
- **users**: name, email, phone, password, school_id (nullable) + tabel Spatie (roles: super_admin, committee, registrant).

## Pendaftaran
- **registrations**: tournament_id, school_id, invitation_id (nullable), entry_path (invited|open), status (draft|loi_submitted|confirmed|rejected|withdrawn), loi_submitted_at, loi_signed_by, loi_signature_path, manager_name, manager_phone, manager_email, notes. Unik: (tournament_id, school_id).
- **teams**: registration_id, category_id, status (draft|roster_submitted|verified|rejected|waitlisted), pot (1|2|3, nullable), seed_rank, home_color, away_color, needs_review (bool), review_reason, verified_by, verified_at. Unik: (registration_id, category_id).
- **players**: team_id, full_name, nisn, birth_place, birth_date, grade, jersey_number, position, is_loan_player, verification_status, verification_note. Unik: (team_id, jersey_number). Index: nisn.
- **officials**: team_id, role (head_coach|assistant_coach|manager_medic), full_name, phone, license.
- **documents**: documentable (morph), type (report_card|birth_cert|family_card|student_card|photo|payment_proof|loi_signed), path, disk (private), mime, size, status (pending|approved|rejected), reviewed_by, reviewed_at, review_note.

## Layanan, harga & keuangan
- **service_packages**: tournament_id, type (hotel|shuttle|meal|other), name, description, unit_price, unit, is_active.
- **registration_services**: registration_id, service_package_id, quantity, arrival_point, notes.
- **discount_rules**: tournament_id, name, min_teams, applies_to (second_team_onward|all), type (percent|fixed), value, priority, stackable, status (draft|active), valid_from, valid_until.
- **payment_accounts**: tournament_id, bank_name, account_number, account_holder, is_active, sort_order.
- **invoices**: registration_id, number, subtotal, discount_total, total, status (unpaid|partial|paid|void), due_on, issued_at, reissued_from_id (nullable).
- **invoice_items**: invoice_id, description, qty, unit_price, amount, **snapshot (json: fee/diskon/aturan yang berlaku saat terbit)**, itemable (nullable morph). Tidak boleh merujuk ulang ke aturan yang bisa berubah.
- **payments**: invoice_id, payment_account_id, amount, method, proof_document_id, status (pending|verified|rejected), verified_by, paid_at.

## Pengaturan & audit
- **settings**: key (unik), value (json), group, updated_by. Contoh key: `branding.accent_color`, `branding.logo_path`, `privacy.retention_days`, `contact.committee`.
- **rule_changes** (atau Spatie Activitylog): actor, subject (morph), field, old_value, new_value, created_at. Wajib untuk perubahan categories, discount_rules, settings, payment_accounts, service_packages.
- **activity_logs**: actor, action, subject (morph), properties (json), ip.
- **notifications** (bawaan Laravel).

## Pertandingan (Fase lanjutan)
- **groups**, **group_teams**, **matches**, **match_results** (lihat rancangan v0.1: group_id/slot, round, home/away, scheduled_at, skor per kuarter json).

## Aturan integritas
- Jumlah pemain/ofisial dibatasi nilai kategori (bukan konstanta). Validasi di Action.
- Submit roster hanya sebelum `roster_deadline`, kecuali pengecualian admin.
- Kuota penuh → tim `waitlisted` bila `waitlist_enabled`.
- NISN unik per turnamen lintas tim.
- Pelanggaran aturan kelayakan: `block` menolak submit, `warn` menandai `teams.needs_review`.
- Perubahan aturan berlaku ke depan; roster/invoice lama tidak diubah otomatis, hanya ditandai.
- Berkas pemain dihapus/anonim setelah `privacy.retention_days`.
