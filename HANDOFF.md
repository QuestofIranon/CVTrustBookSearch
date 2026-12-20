# Book Search - Handoff

Everything we have on the book search project, pulled together before Marcus left. Sorry it's a bit of a pile. Sections are roughly in the order people sent them to me.

---

## 1. Note from Marcus

Hey, whoever picks this up. Quick brain dump before I go.

The app is the Laravel + Vue + Inertia starter, running in docker. The search page is at `/books`. It goes through `BookSearchController`, which calls the Open Library search API (https://openlibrary.org/developers/api). It works, mostly. Jordan found some titles give back the wrong books, I never tracked that down. I also started on author search in the controller, but there's no field for it on the page yet.

I limited the `fields` on the Open Library request to speed things up, so right now we only get the title and the work key back. You'll need more than that for the book details stuff.

We got rate limited (429s) during the demo to leadership. Open Library also asks people hitting their API a lot to send a User-Agent with an app name and contact email. Never got to it.

Heads up, the security scan flagged the Node version in the dev container. We're also a couple of Laravel versions behind and Inertia has a v2 now. I was planning to do the upgrades after launch, but use your judgement.

The install steps in the README should get you running. Good luck!

---

## 2. Kickoff meeting notes

Attendees: Priya (product), Sam (design), Jordan (QA), Marcus

- book search for the member site, people want to find books by title
- results as a list of titles sorted by title A to Z
- show the top 10 results
- clicking a title opens it up and shows more:
  - first year published
  - median number of pages
  - authors
  - first sentence
  - an image of the book
- each result should be its own Vue component (Sam wants to reuse it on other pages)
- Priya: filter by author too
- language filter? (Priya to check with members)
- Sam: should look decent on phones
- testing: everything needs tests, CI blocks the merge without them
- Marcus: Open Library is free, no key needed
- next meeting: TBD

---

## 3. Slack thread, #book-search (pasted)

**Priya:** members keep asking if they can search by writer name and not just the title

**Marcus:** yeah the api supports it, just haven't wired it up

**Priya:** also subject. like "science fiction" or "cooking"

**Priya:** and someone wanted "books from the 90s" so a year range I guess? first published year

**Sam:** can we get a thumbnail of the cover in the expanded view

**Marcus:** it's already in the list from the kickoff

**Priya:** language came back as a yes btw, people want english / spanish / french at least

**Priya:** honestly users want the newest stuff first, alphabetical is kind of useless

**Jordan:** 10 results feels thin. 20 a page feels better and then let people page through

**Priya:** 👍

**Sam:** dark mode??

**Priya:** not now

**Priya:** can someone make search feel fast. it feels slow

**Marcus:** it's mostly Open Library being slow tbh

**Devon (infra):** reminder node 18 is EOL, please get off it. targets for this round: Node 24 LTS, Laravel 13, Inertia 2. nothing else needs upgrading

**Priya:** we might move to Google Books at some point, don't build for that now though

**Priya:** ok also I want people to be able to save favorites into a reading list

**Jordan:** that needs accounts right?

**Priya:** ugh yes. let's punt favorites to v2

---

## 4. Ticket backlog (export)

| Ticket | Title | Status | Notes |
|---|---|---|---|
| BOOK-1 | Search books by title | Done? | Marcus's controller |
| BOOK-2 | Results list, top 10 | In progress | |
| BOOK-3 | Expand book to show details | To do | see kickoff notes |
| BOOK-4 | Book result component | To do | reusable, Sam |
| BOOK-5 | Filter by author | To do | |
| BOOK-6 | Subject search | To do | |
| BOOK-7 | Publish year range | To do | "books from the 90s" |
| BOOK-8 | Language filter | Blocked | waiting on Priya |
| BOOK-9 | Pagination | To do | |
| BOOK-10 | Sort options | To do | |
| BOOK-11 | Favorites / reading list | To do | |
| BOOK-12 | Make search faster | To do | |
| BOOK-13 | Upgrade Node | To do | infra asked |
| BOOK-14 | Look up books by writer | To do | |
| BOOK-15 | Tests for search | To do | tests can't hit the real API, CI has no network access |

---

## 5. Email from Compliance (forwarded)

> **Subject:** Q3 web reminders
>
> Hi all,
>
> A few quick reminders for any team shipping changes to member-facing pages this quarter:
>
> - Cookie banner text was updated, please pull the latest copy from the shared drive.
> - Don't log member emails or IDs in application logs.
> - Legal reminded everyone the site has to meet our usual accessibility standards.
> - Third-party scripts need a security review before going to production.
>
> Thanks,
> Compliance

---

## 6. QA notes (Jordan)

- searched "dune", got results, ok
- searched "Pride & Prejudice", got a bunch of books that aren't Pride and Prejudice??
- refreshed the page and lost my whole search. would also be nice to send a search link to someone
- when Open Library was down last Tuesday the page just spun forever, no message
- searching for something nonsense shows a blank page, not "no results"
- sometimes if I change the search quickly the results jump back to the old search?? couldn't repro reliably
- haven't tested on phone yet
