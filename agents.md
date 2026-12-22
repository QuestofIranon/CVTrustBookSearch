# Project Development Guidelines

## General

- Follow existing architectural patterns and conventions.
- Prefer minimal, maintainable changes.
- Avoid unrelated refactoring and unnecessary abstractions.
- Do not implement speculative requirements.

## Requirements

- Review relevant tickets and project documentation before implementation.
- Identify ambiguities and conflicting requirements.
- Document significant assumptions and decisions.
- Ensure member emails, IDs, and PII are never written to application logs.

## Dependencies

- Only use existing dependencies, new dependencies must go through a security review first

## Validation

- Add or update tests for changed behavior.
- Run relevant tests and linting before considering work complete.
- Report failed tests and known limitations honestly.

## Documentation

- Update documentation when application behavior or setup changes.
- Record significant technical decisions and their rationale in a decision log for the task being worked on

## Commits

- Keep commit titles/messages concise and to the point
- The currently active phase name must be in the commit message
- Use the commit body to include any additional information about the commit if necessary
- Commit history must be preserved, never squash commits

## Pull Requests

- Pull requests should include the ticket(s) in the name like [book-1]
- Pull requests should list all changes made
- Commit history must be preserved, never squash commits
- when there are UI changes, include screen shots of the changes in the pull request for both mobile and desktop view

## Testing and Quality Assurance

- tests should never hit real infrastructure, use appropriate mocking
- unit tests are required
- feature tests are required under `tests/Feature` and should be separated into sub directories based on the feature they are covering

### Testing Strategy

**Use Data-Driven Tests Where Possible:**

Tests should be data-driven to reduce duplication and improve maintainability. Instead of writing repetitive test cases, use arrays of test data with `.forEach()` or similar patterns. This applies to both frontend and backend tests.

**Frontend Examples (not necessarily from this project):**

```typescript
// ✅ GOOD - Data-driven tests
const exemptPaths = [
    { path: '/account/dashboard', description: 'dashboard path' },
    { path: '/account/dashboard/analytics', description: 'dashboard subpath' },
    { path: '/account/volunteers', description: 'volunteers path' },
]

exemptPaths.forEach(({ path, description }) => {
    it(`should return true for ${description}`, () => {
        const result = isPathSubscriptionExempt(path, 'account')
        expect(result).toBe(true)
    })
})

// ❌ BAD - Repetitive tests
it('should return true for dashboard path', () => {
    const result = isPathSubscriptionExempt('/account/dashboard', 'account')
    expect(result).toBe(true)
})

it('should return true for dashboard subpath', () => {
    const result = isPathSubscriptionExempt('/account/dashboard/analytics', 'account')
    expect(result).toBe(true)
})
```

**Backend Example, (use as a style example, it is not from this project):**

```typescript
// ✅ GOOD - Data-driven tests
const testCases = [
    { hours: 24, expected: true, description: 'within grace period (24 hours)' },
    { hours: 47, expected: true, description: 'within grace period (47 hours)' },
    { hours: 50, expected: false, description: 'after grace period (50 hours)' },
]

testCases.forEach(({ hours, expected, description }) => {
    it(`should return ${expected} for subscription expired ${description}`, async () => {
        const subscription = createMockSubscription({
            currentPeriodEndDate: new Date(Date.now() - (hours * 60 * 60 * 1000)),
        })
        const result = await checkSubscriptionIsActive({ accountSlug: 'test-account' })
        expect(result).toBe(expected)
    })
})

// ❌ BAD - Repetitive tests
it('should return true for subscription expired 24 hours ago', async () => {
    const subscription = createMockSubscription({
        currentPeriodEndDate: new Date(Date.now() - (24 * 60 * 60 * 1000)),
    })
    const result = await checkSubscriptionIsActive({ accountSlug: 'test-account' })
    expect(result).toBe(true)
})

it('should return true for subscription expired 47 hours ago', async () => {
    const subscription = createMockSubscription({
        currentPeriodEndDate: new Date(Date.now() - (47 * 60 * 60 * 1000)),
    })
    const result = await checkSubscriptionIsActive({ accountSlug: 'test-account' })
    expect(result).toBe(true)
})
```

**Benefits of Data-Driven Tests:**

- Reduces code duplication significantly
- Makes it easier to add new test cases (just add to the array)
- Improves test maintainability
- Keeps test descriptions consistent
- Easier to review and understand test coverage
- Reduces potential for copy-paste errors

## Project Information

- The app is a Laravel + Vue + Inertia project which runns in docker.
