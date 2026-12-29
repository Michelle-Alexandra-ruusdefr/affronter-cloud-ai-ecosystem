# Affronter Skill ZIP 1.0

A skill archive is declarative and data-only.

## Required

Either `SKILL.md`, or `skill.json` with non-empty `name` and `instructions`.

```json
{
  "id": "secure-wordpress-review",
  "name": "Secure WordPress Review",
  "description": "Reviews WordPress changes with a security checklist.",
  "version": "1.0.0",
  "instructions": "Review the supplied change. Separate evidence, risks and recommended fixes."
}
```

Allowed archive entries: `.json`, `.md`, `.txt`. Maximum upload: 2 MB; maximum uncompressed content: 1 MB; maximum 40 entries. Executable code is rejected and never evaluated.
