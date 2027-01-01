# NOVA Self-Hosted AI — Deployment and Engineering Plan
Version: 1.0
Repository: grabuild/grabuild
Branch: new-control-cms
Hosting target: Grabuild cPanel server
External model APIs: prohibited by owner decision
Paid AI APIs: prohibited by owner decision

## 1. Current verified application facts
- The repository is a PHP website with a custom PHP control panel.
- Admin authentication is initialised by control/includes/bootstrap.php.
- The current admin data layer stores JSON records under a private_data directory outside public_html, with restrictive file permissions.
- Admin pages call require_admin() and use CSRF tokens for POST forms.
- cPanel deployment copies website directories into /home/grabuild/public_html.
- Existing control-panel records include users, audits, messages and acquisition leads.
- NOVA knowledge sources are stored in content/ and are currently public website repository content. Do not put private customer data or secrets in these files.
- No NOVA chat backend, model runtime, visitor conversation store, inference service or admin conversation viewer is confirmed as implemented by this document.

## 2. Non-negotiable design rules
- No paid or free external AI inference API.
- Do not send visitor prompts, email addresses, chat transcripts, website data or audit details to a third-party model provider.
- The model and retrieval corpus must be hosted on infrastructure controlled by Grabuild.
- Enforce visitor and admin access control server-side.
- Public visitors must never access admin summaries, internal notes or another visitor's records.
- Do not expose model files, prompts, logs, embeddings, database files or credentials through the public web root.
- Keep the current CMS routes and existing audit, account and messaging workflows intact.
- AI responses must be grounded in approved Grabuild knowledge and actual retrieved evidence; no invented site audit results.
- Provide a safe non-AI response when the model service is unavailable; clearly disclose that the assistant is temporarily limited.

## 3. Recommended architecture
A. PHP application layer on the existing cPanel site:
- Public chat interface and authenticated admin assistant interface.
- Session creation, rate limiting, CSRF/origin checks and request validation.
- Server-side visitor ownership checks for every conversation/message lookup.
- Email verification workflow before allowing retrieval of previous chat history.
- Admin-only transcript and Bengali summary pages behind require_admin().
- Human handover records linked to the relevant conversation.
- Minimal audit-safe logs; never log full prompts, emails or message bodies unnecessarily.

B. Local inference layer:
- Preferred runtime candidate: Ollama or llama.cpp server, subject to OS, architecture, RAM, CPU instruction support, disk, process permissions and hosting policy.
- Bind inference service to localhost or a private socket only; never expose an unauthenticated model port publicly.
- PHP calls the local inference service over loopback/private network with strict timeouts and bounded input/output.
- Keep model weights outside public_html with read-only permissions for the inference account.
- Use a model with a licence suitable for commercial use; verify exact model licence and redistribution terms before deployment.
- Choose quantisation and context length only after resource benchmarking.
- If cPanel shared hosting prohibits persistent processes or lacks sufficient RAM, do not attempt to run a large model there. Use a separately controlled Grabuild-owned server/VPS only if the owner approves and it remains under Grabuild control. This is not an external AI API; it is self-hosted infrastructure.

C. Retrieval-augmented generation (RAG):
- Approved public knowledge: content/nova-knowledge-base.md, content/nova-seo-playbook.md and future curated internal documentation.
- Retrieve only relevant excerpts for each question; do not blindly load all files into every prompt.
- Keep client records out of the global knowledge index. Retrieve a visitor's own data only after identity and ownership checks.
- Start with keyword/full-text retrieval; add local embeddings/vector search only if the server can support it.
- Cite source sections internally in the admin debug trace; visitor answers should not invent citations.

D. Data store:
- Prefer existing private_data/control-cms area for small-volume initial records, with file locking, strict permissions, atomic writes and retention limits; consider SQLite only after checking PHP SQLite support and backup/locking behaviour.
- Suggested records: nova_conversations, nova_messages, nova_handover, nova_summaries, nova_email_verifications, nova_rate_limits.
- Use random unguessable conversation IDs; do not use sequential IDs as authorisation.
- Store email verification tokens as hashes, expire them, rate-limit requests and avoid account enumeration.
- Store a verified visitor's ownership token/session binding; never accept email alone as proof of identity.
- Store summary separately from transcript and retain original messages unchanged.
- Define retention/deletion policy and publish a clear privacy notice before launch.

## 4. Server capability check — required before model installation
Collect these facts from cPanel/hosting support:
- Hosting type: shared, reseller, managed VPS or dedicated server.
- Operating system and version; CPU architecture and available CPU cores.
- RAM total and memory limit available to the account/process.
- Disk free space and storage type.
- Whether SSH and shell access are enabled.
- Whether persistent background services/systemd/Docker are allowed.
- Whether outbound network is restricted; local loopback connections allowed.
- PHP version, execution time, memory_limit, extensions (curl, json, mbstring, fileinfo, sqlite3/PDO_SQLite).
- Whether the hosting provider permits local AI model inference and long-running CPU workloads.
- Any process/CPU/IO limits and fair-use rules.

Do not install model weights or start a model service until the provider confirms that the workload is permitted and resource capacity is sufficient.

## 5. Model selection policy
Do not hard-code a model choice before benchmarking. Evaluate candidate open-weight instruction models for:
- commercial-use licence and redistribution obligations;
- fluent Bengali and natural British English;
- reasoning quality for SEO explanations;
- factual discipline and instruction-following;
- context-window needs;
- quantised memory footprint;
- CPU-only tokens/second and time-to-first-token;
- prompt-injection resistance and safe refusal behaviour.

Run a fixed evaluation set in Bengali and British English. Include SEO technical diagnosis, local SEO, pricing, audit status, privacy boundary tests, cross-client data-isolation tests and abusive/upset visitor tone tests. Record accuracy, hallucination rate, latency and resource use. Do not claim model quality based only on benchmark marketing.

## 6. Safe rollout sequence
Phase 0 — infrastructure verification:
- Obtain hosting capability facts and provider permission.
- Confirm backups and current deployed commit.
- Do not change existing live CMS files.

Phase 1 — knowledge and design:
- Maintain curated knowledge sources in version control.
- Build a source manifest and retrieval tests.
- Review privacy notice, retention and deletion requirements.

Phase 2 — application foundation:
- Add chat UI, secure session creation, visitor email notice, CSRF, rate limiting and private storage.
- Add admin-only conversation list, transcript and Bengali summary placeholder.
- Add human handover record.
- Use an explicitly labelled limited/preview mode until local inference is installed.

Phase 3 — local inference:
- Install a licensed model in a private location.
- Bind runtime to localhost only.
- Add a PHP adapter with timeout, health check and strict output limits.
- Test resource usage and restart behaviour.
- No third-party telemetry or external inference.

Phase 4 — retrieval and quality:
- Add retrieval from approved knowledge documents.
- Apply the public/admin system policies separately.
- Run bilingual and adversarial tests, especially client isolation.
- Keep a human escalation route.

Phase 5 — controlled launch:
- Enable for a small test group.
- Monitor latency, failures and resource pressure without retaining unnecessary message content.
- Provide pause/disable switch.
- Launch publicly only after privacy, security and load tests pass.

## 7. Launch acceptance criteria
- Model inference stays on Grabuild-controlled infrastructure.
- No third-party model API calls or hidden telemetry.
- Public chat works in Bengali and English and follows the visitor's language.
- Admin NOVA always replies in Bengali.
- One visitor cannot access another visitor's conversation, even by changing request parameters.
- Email alone cannot unlock conversation history.
- Admin summaries and handover data are inaccessible without admin authentication.
- CSRF, rate limits, input length limits and safe output rendering are in place.
- No false claims about audits, rankings, analytics access or completed actions.
- Model outage produces a clear limited-mode response.
- Existing site, CMS, audit portal, member accounts and admin functions continue to work.
- Server provider explicitly permits the chosen inference workload.

## 8. Operational note
A knowledge base is not itself an AI model or inference engine. It provides grounded reference material to a model. A working self-hosted assistant requires the PHP application, a locally running licensed model, retrieval, secure data handling and tests. Do not describe NOVA as fully AI-powered until local inference is running and verified.
