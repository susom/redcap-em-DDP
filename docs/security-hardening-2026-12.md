# Security hardening — December 2026

`pages/DDP_data_service` and `pages/DDP_metadata_service` are no-auth pages. REDCap core calls them server-to-server,
and in that call it sends only `user`, `project_id`, `redcap_url`, `id` and `fields`, with no credential. Anyone could
call them directly. The only gate was that the project had an approved IRB, so the data service fetched STARR clinical
data for any MRN with the institutional token.

## Change

* New required system setting **`ddp-shared-secret`** (password field).
* `DDP::requireSharedSecret()`, called first on both pages, requires `ddp_key` in the query string to equal that secret
  (`hash_equals`). It **fails closed**: if the secret is not configured, every request is refused (403).

## Deploy steps (production, Control Center)

1. **Control Center → External Modules → DDP → Configure**: set *DDP web service shared secret* to a long random value
   (for example 40+ characters from a password generator).
2. **Control Center → DDP Middleman Setup** (this module's Control Center link) shows the two exact URLs to use, with
   the key already percent-encoded. Copy them into **Control Center → Dynamic Data Pull (DDP) → Custom** (metadata and
   data web service URLs) and save. Reopen *DDP Middleman Setup*: both should say "set correctly".
   If you type the URLs by hand, percent-encode the secret: a raw `+`, `&` or `#` in the query string changes the value
   and every request gets 403.
3. In a DDP project, open the DDP mapping page and fetch data for a test record to confirm it still works.

Do these right after deploying the new code; DDP stops working until the key is in both places.

## Verification (local REDCap 17.6.7)

| Case | Before | After |
|---|---|---|
| Data / metadata service with no key | processed (reached IRB and STARR logic) | 403 |
| Secret not configured | n/a | 403 (fail closed) |
| Wrong key | n/a | 403 |
| Correct key (as REDCap sends with the configured URL) | n/a | processed as before |

## Follow-up (Copilot review of #2)

* `pages/DDP_setup.php` (Control Center, superusers) compared the configured URLs with key-less ones. After the deploy
  steps it asked to "update" correct URLs, and showed key-less URLs as "set" even though they now get 403. It now builds
  the expected URLs with `&ddp_key=` plus the percent-encoded secret, compares against those, and shows exactly what
  to paste. The current configured value is not echoed, because it may contain the key. It says so when the secret
  isn't set yet.
* The setting help text and the deploy steps now say to percent-encode the key (or copy the URLs from the setup page).

| Case (secret `Ab+c&d#e/9TEST`, local test value) | Before | After |
|---|---|---|
| URLs configured with the percent-encoded key (correct) | helper: "Please update" both | helper: set correctly |
| URLs configured with no key (every request 403) | helper: "set" | helper: shows the URLs to set |
| URLs with the raw, unencoded key | helper: "Please update", service 403 | helper: shows the URLs to set; service 403 |
| Service with the percent-encoded key | passes the key check | passes the key check (unchanged) |

### Second commit on #3: superusers only

The setup page reads and shows the system-wide secret, but it had no access check. A Control Center link does not
restrict who can open the page, so any logged-in user could request it directly. The page on master (#2) has the
same gap, and it echoes the configured URLs, which contain the key once DDP is deployed. The page now refuses
anyone who is not a superuser (403).

| Case | Before | After |
|---|---|---|
| Non-superuser opens the setup page | page shown, including the keyed URL | 403, no key |
| Superuser | helper works | helper works |

(In-process on local REDCap 17.6.7. The superuser case sets the framework's superuser flag directly, because there
are no superuser credentials in the local environment.)
