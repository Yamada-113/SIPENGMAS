---
name: ai-frontend-resources
description: Use when planning or implementing front-end features that integrate AI APIs, SDKs, OCR, speech, image generation, or other AI capabilities.
---

# AI Front-end Resources and Integration

Use the [awesome-ai-frontend resource list](https://github.com/thestriver/awesome-ai-frontend) to discover APIs, SDKs, examples, and learning materials. It is a curated link list, not an installable package or a guarantee that every listed resource is current. Verify the selected tool against its official documentation before implementation.

## Workflow

1. Clarify the user-facing capability and map it to a resource category: text, speech, image analysis/OCR, image generation, code sample, or learning material.
2. Compare candidate services using current official documentation. Check supported inputs and outputs, authentication model, pricing, rate limits, regional availability, data retention, and licensing.
3. Follow the repository's existing architecture and dependencies. A resource list alone is not a reason to add an SDK or dependency.
4. Implement the integration behind a clear application boundary:
   - Keep provider secrets on the server. Never place permanent API keys in browser code or public environment variables.
   - Authenticate and authorize requests; validate input and uploaded files on the server; enforce size, rate, and timeout limits.
   - Handle loading, empty, cancellation, network, provider, and validation states explicitly. Make retries safe and avoid duplicate submissions.
   - Treat model output as untrusted. Render plain text with safe DOM APIs, validate structured output against an expected schema, and sanitize any supported rich text.
   - Explain relevant data use to users and avoid sending unnecessary personal or confidential data to providers.
5. Test successful and failure paths, including invalid input, oversized uploads, unauthorized requests, provider errors, malformed output, and safe rendering.

## Examples

- **Text generation:** The browser submits user input to an authenticated application endpoint. The server calls the chosen provider using a server-side secret, validates the response, and returns only the fields needed by the interface.
- **OCR or image analysis:** The browser accepts the supported image type and gives clear size guidance. The server validates file type and size again, authorizes the request, and returns a bounded result that the interface renders as text rather than HTML.

## Resource-selection checklist

- Is the resource still maintained and compatible with the project's framework and runtime?
- Does its authentication model keep long-lived secrets out of the browser?
- Are cost, quotas, privacy, and failure behavior acceptable for this feature?
- Is the result format safe and predictable enough for the interface?
- Is there a focused test for both the successful path and the most important failure path?
