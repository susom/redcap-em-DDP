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
2. **Control Center → Dynamic Data Pull (DDP) → Custom** (the web service URL settings): append
   `&ddp_key=<the same value>` to **both** the metadata web service URL and the data web service URL. Save.
3. In a DDP project, open the DDP mapping page and fetch data for a test record to confirm it still works.

Do these right after deploying the new code; DDP stops working until the key is in both places.

## Verification (local REDCap 17.6.7)

| Case | Before | After |
|---|---|---|
| Data / metadata service with no key | processed (reached IRB and STARR logic) | 403 |
| Secret not configured | n/a | 403 (fail closed) |
| Wrong key | n/a | 403 |
| Correct key (as REDCap sends with the configured URL) | n/a | processed as before |
