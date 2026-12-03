# Changelog

All notable changes to this project are listed here. The project uses [semantic versioning](https://semver.org).

## [0.1.2] - 2026-12-03

### Fixed

- Get a corrected delivery from DigitalTolk. A `translation.ready` callback reopens a finished package. The sync downloads a language again when the adapter shows a new `delivery_id`, also after the language was downloaded, imported or reported. It reports the import with the `delivery_id` of the imported files. After the update, run the database compare for the new column `delivery_id`.
- A callback that arrives during a sync run is no longer lost. The sync keeps the package open and checks it again in the next run.
- The Import button refuses a translation that the sync replaced after the page loaded. The editor checks the new translation first.
- A language that the site downloaded with 0.1.1 and did not report yet finishes as in 0.1.1. A queued import is not lost.

## [0.1.1] - 2026-11-18

### Fixed

- Add the setting Tenant (`DT_TMS_TENANT`) and send it as the `X-Tenant` header with every adapter call. It is needed when the site uses a personal access token of a technical user, which otherwise gets HTTP 403.
- Send the signed `If-None-Match` header with the upload to storage. Without it, the storage refused every upload with HTTP 403.

## [0.1.0] - 2026-11-13

### Added

- Backend module Web, Translations: send pages, preview translations, import and cancel.
- Command `dttms:sync`: send queued packages, poll, download, import and report each language.
- Signed callback endpoint `/dt-tms/callback`.
- Import into review in the module, or at once into a workspace.
- Flag for items that changed after the package was sent.
- Release ZIP that installs from a Composer artifact folder or with the Extension Manager.

### Security

- Never send "HTML" content elements, and keep the source text of fields where a translation adds scripts or active HTML.
- Allow signed links only to the adapter host and the configured storage hosts, uploads only with PUT, and downloads up to 50 MB. Add time limits to every request.
- Allow plain http to local hosts only in the TYPO3 Development context.
- Keep the target of "external URL" pages from the source.
- Check edit rights, file reference rights, locked pages and language access for send, preview, import and cancel.
