# Ai Notes

- I have been using Codex with the VSCode plugin for a majority of AI work
- In addition, I used the ponytail plugin generally set to high to help eliminate unnecessary code and changes
- I pulled in a template for agents.md that I've been using as a start for other projects, I pulled in the testing criteria from another project

## planning/setup phase

- I initially went through handoff.md and picked out the tickets and additional requiremetns
- I asked ai to check against both files and determine if I missed any requirements
- I pulled in BOOK-22 through BOOK-25
- It suggests due to time restrictions I should skip over the upgrades for now despite my original higher prioritization
  - decided to move upgrades until after the initial search books by feature title was completed
- Most of my plan document was written by hand, I preferred to have better understanding of what is going on before handing off work to codex

## Phase 1 ticket notes

### Book-1

- I added additional testing requirements to agents.md since unit tests were not being produced.

### Book-16

- had to correct the ai plan for how to handle cases when environment variable isn't set, it assumed it should send a place holder but I specified to not use the identifiers at all if they are not configured
- small straightforward ticket so not much else was necessary to change

### Book-2

- initially we determined this was just a validation ticket, but then tests were noticably missing so that got added in as a requirement
- the ai wanted to sort alphabetically, I redirected it to sort by newest based on the handoff notes ( while it was initially mentioned to do A-Z, Priya mentioned that users want to see the newest) which became a functional change for the ticket requirement
- provided the open library documentation to codex
- I now see why filter by author is important, searching for dune doesn't prove frank herbert's dune in the results

### BOOK-4

- needed to make some revisions to the proposed ui (only show one line). If possible I'd want to have a designer review as well.

### BOOK-19

- I spent some additional time preplanning BOOK-19 before delegating it to codex, the information can be found in ./PLAN_book-19.md (original plan can be found in git history)
- Codex found some oversights on my part, I confirmed it was correct and we updated the plan
- Codex proposed additional changes beyond the scope which I declined
- Codex got in an overengineering loop, I declined the over engineered features given the remaining time I have and the currentlya assumed scope and scale of the project (see the plan document for more information)

## Write Up/ Conclusion

I spent roughly an hour on setup, an hour on preplanning/planning, and then roughly 4 - 5 hours on implementation.

I was updating the agent.md throughout to project to cover edge cases in the output I missed (ie - clarifying test and PR expectations). After the initial ticket, I also started reviewing the changes the ai planned to make before having it make it instead of just a post.

### retrospective

- In retrospect or a less time-restricted case I'd spend more time up front writing out the planes. I feel as though I left too much uncertainty to the AI. Most of the plans it came up with were fine though.
- I stuck with the ticket formatting presented in the handoff, however it lacked a details section. I would typically do more planning for the tickets up front before prioritizing. I added notes based on other details in hand off and readme and worked with codex to determine plans of action at the start of working on a ticket.
- The database and authentication setup were mostly ignored because they were out of scope of what is necessary for book search v1. It was mentioned that we want to save favorites, but that was punted to version 2 because of not having users set up. It's unclear if user setup would actually need to be a phase on this project, or if that is managed by someone else. *I'd recommend doing it in parallel since it's a considerably different domain*

### What I'd do differently next time

- spend more time defining tickets up front ie) their specs, acceptance criteria. I'd want to do some actual grooming and work with stakeholders to gain more details as well.
- I'd look into a standard for setting up an overall API design up front, something like open api with defined contracts.
- I didn't really leave comments on the PRs in github, I directly requested changes through codex. For better visibility I'd probably document tickets.
- I neve setup a standard for prs, this is something I'd do early given more time.
- I'd add more guidelines and guardrails around code linting/layout

### next steps

- I'd continue to iterate on the agent setup, I'd like to move to a more autonomous setup where I define tickets, specification details, it picks up the ticket and creates a detailed plan I approve, and then it makes the changes and create a PR. (Something like that, I'd also need to align with standards of the team)
- setup ai-driven ui tests like playwright
- standardize decision recording (ADRs perhaps?)
- Additional review of book-19 (I merged it in, but noted that I only did it for the sake of the assessment)
- Move to book-12 ticket, book-19 might have fixed the slowness - also worth looking into ways to make the page feel less slow/ be perceived as faster
- obtain more details about the user and auth requirements to determine if another phase is necessary
- document architecture and database schema more closely before phase 3 and beyond.
- Continue to phase 2 once the security review detail is confirmed
- Continue to phase 3
