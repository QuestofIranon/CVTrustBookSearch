# BOOK-19 Planning

| Ticket | Title | Status | Notes |
| -------- | ------- | -------- | ------- |

| **BOOK-19** | Investigate rate limits | To do | expected outcome: - Reduce avoidable API requests. - Handle HTTP 429 responses gracefully. - Inform users when rate limiting prevents a search. |

## Pre-amble

Due to the potential complexity of BOOK-19 I wanted to give it some more pre-planning time.

## Known issues

- We hit the rate limit when making requests against open library

## Current mitigations

- with #BOOK-16 we added the required identifiers to the header, open library states they provide a 3x higher request limit to properly identified application requests

## Unknowns

- Not much information is currently available regarding usage or anticipated number users of our application.

## Rate Limits

| Request type | Rate limit |
|--------------|------------|
| Unidentified | 1 request per second |
| Identified | 3 requests per second |

## Potential fixes

### Response Caching
  
- openlibrary requests responses to be cached
  - we have memcache within the project already, can utilize that for an initial cache implementation given we do not risk running out of space.

negative is that we run the risk of running out of memory and would need a slower fall back, but usage rate is still unknown. For the initial mvp we can use this and then replace with redis and dedicated memroy or another cache tool later.

Caching key would be on the search criteria (for now, just the book name)

We could also cache individual book details, but this risks additional memory usage and require making additional requests on a miss. We assume the metadata doesn't change frequently though so it could be stored longer - 24 hours or even 1 week? 

### Handle Retry-After

- We should handle retry-after on the 429 responses, though this could cause an issue if multiple requests are being made at once.

### Request bundling

- Making bundled requests is another potential solution, this would be more complex to set up and since we do not have user metrics it's unkown how much this would benefit us and what bundling strategies would be a good fit.

### Bulk download all data

- An alternative to response caching would be to use the bulk downloads provided by open library and serve it ourselves. This would remove the rate limiting issue, but add additional data we must maintain and potentially drive up storage costs.
- Another negative is that we were also considering pulling in google books or other providers in the future, we would need to consider how to work around introducing additional providers.

I only recommend this as a fall back if other fixes don't mitigate the issue.

## Proposed Solution

- I propose that given the unknown user statistics and recommendation from open library, we use memcached to set up response caching keyed on the search criteria. It should be cached for 3 hours.
- We should also handle Retry-After with a back off that tries again after the provided time.

## Future considerations

- We should hook up some telemetry to gather metrics (this should be a new ticket)
- Investigating additional caching at the api layer between the frontend app and the api
  - This has additional security risks to consider if we gate the app behind registration in the future

## AI FEEDBACK

todo: Request AI Feedback and have it document the plan below here

----
