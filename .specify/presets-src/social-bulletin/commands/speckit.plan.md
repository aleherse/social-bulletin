## Project rules: the installed preset

Before anything else, check that this project's Spec Kit preset is installed and current:
`.specify/presets/social-bulletin/preset.yml` must exist and carry the same `version` as `.specify/presets-src/social-bulletin/preset.yml`.
If it is missing or older, stop and ask the user to run `make speckit`:
without it, the template this command loads is Spec Kit's upstream one, which lacks this project's test rules.
