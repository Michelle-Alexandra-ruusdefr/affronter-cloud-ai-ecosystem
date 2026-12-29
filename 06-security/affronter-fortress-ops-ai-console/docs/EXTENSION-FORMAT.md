# Affronter Declarative Extension ZIP 1.0

The core marketplace accepts data-only extensions. It never executes uploaded PHP or JavaScript.

```json
{
  "id": "publishing-templates",
  "name": "Publishing Templates",
  "description": "Declarative templates for publishing workflows.",
  "version": "1.0.0",
  "capabilities": ["prompt-templates"]
}
```

Put this object in `extension.json`. Allowed archive entries: `.json`, `.md`, `.txt`. Maximum upload: 2 MB; maximum uncompressed content: 1 MB; maximum 50 entries.

Extensions that execute code must be shipped as separate WordPress plugins and pass an independent security review and release gate.
