# Agent instructions

## Version control (jj)

- The agent manages commits (agent-managed mode of the jj workflow).
- The review bookmark is `main`. The owner moves it after reviewing; the agent never moves, creates or deletes it.
- Commit style: short imperative subject in plain English (e.g. `Fix bulletin generation for multiselect groups`),
  plus a body with the reason and how the change was verified.
- Never push unless asked.
- Work in the default workspace: move `@` to where the work goes (`jj new <rev>`), folding the owner's
  uncommitted edits into a described change first. Don't create extra workspaces.

## Layout

- `server/` mirrors the web root of the production site (`~/iris-psy.org.ua/questionary` on the hosting).
  Generated questionnaire pages (`android_asset/*/quest*.html`) and study media are not tracked; they live only
  on the server (and in local snapshots under `Archive/`).
- Repo root: the XML questionnaire compiler (`transform.py` + XSLT + XSD).
- `Archive/` holds local server snapshots with real secrets and participant data. Never commit anything from it
  verbatim; never copy secrets out of it.

## Secrets and environments

- Secrets live in `config/secrets.php` on each server (untracked, never in the repo; see
  `server/config/README.md`). The hosting's `open_basedir` confines PHP to the web root.
- The agent works only against staging (staging-only FTP and MySQL credentials). It has no production access
  and never deploys to production; the owner deploys reviewed revisions (`main`) with `deploy/deploy.py`.
- Participants self-register at any time, so production changes must be backward compatible with published
  links and must not need downtime.
