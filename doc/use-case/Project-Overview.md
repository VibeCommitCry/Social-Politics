# PolitiConnect: project overview

This document explains the goal of PolitiConnect: what it is, where its data comes from, and what it should let people do. It is written for people and for Claude sessions working on the project. It describes the goal only. Planning, architecture and technical decisions live in other documents.

PolitiConnect is a working name.

## 1. What PolitiConnect is

PolitiConnect helps ordinary people follow Dutch national politics: what the Tweede Kamer (the Dutch House of Representatives) does, what it decides, and how each political party votes, without having to understand parliamentary procedure or dig through government records.

Following national politics closely is hard. Parliament is busy all the time, much of what it does is procedural, and the parts that matter get buried or reach people late, filtered through news coverage and commentary. None of this information is secret. It is official, public and complete. The problem is that raw records are not something a busy, curious person wants to read.

PolitiConnect takes that official record and makes the parts that matter easy to see, browse and trust, with no editor or commentator between the citizen and the facts.

**Who it is for:** someone who wants to check in now and then and get a straight answer to simple questions, such as "what happened in parliament recently?" and "did my party vote the way I expected?". It is not built for researchers or journalists who want to export and analyse raw data; tools for that already exist.

## 2. Where the data comes from

All facts in PolitiConnect come from the Tweede Kamer's own open data: the official, public record that the Tweede Kamer publishes about its own work. It contains, among other things:

- the parties in parliament and their seats;
- the members of parliament and which party they belong to;
- the activities of parliament: debates, committee meetings, voting sessions, both held and planned, and what is on their agenda;
- the subjects parliament deals with, such as bills and motions, and their texts;
- the decisions taken, and whether they passed;
- how each party voted.

PolitiConnect regularly copies this record and presents it. It never edits, corrects or adds to the facts. If something is in the app as a fact, it is in the official record.

## 3. Principles

**Always neutral.** PolitiConnect has no opinion. It does not judge parties, decisions or votes, and it does not decide for the user what is important. Its own words describe; they never praise or criticise.

**Facts only from the record.** Names, numbers, dates, outcomes and votes always come from the official record. Nothing in the app creates them.

**Two lenses on the same facts.** Most of what parliament formally decides is procedural: referring something to a committee, changing an agenda, noting that something was received. That split is handled differently depending on what the user is doing:

- When someone is **browsing what has been happening**, procedural noise is hidden, so the substantive things stand out.
- When someone is **looking at a party's voting record**, nothing is hidden. A procedural vote is still a real vote, and hiding it would make a party's record look cleaner or emptier than it is.

**User opinions are the users', not the app's.** Where users can give their opinion, the app shows what its users think, always next to the official outcome and never instead of it.

**No account needed to follow politics.** Everything works without signing in. A light sign-in is only asked for the few things that need it: saving your own subjects and voting in a poll.

## 4. Primary use cases

### 4.1 Scroll through what parliament is doing

**The idea.** A social-media-like feed of parliament's activities: debates, committee meetings and voting sessions, newest first. Each activity shows what was on its agenda and, once it has taken place, what was decided and how the parties voted. Upcoming activities appear too, clearly marked as planned. From an activity the user can open a decision to see what it said, whether it passed, and how each party voted.

**The why and purpose.** People already know how to scroll a feed. Putting parliament's work in that familiar form lowers the effort of keeping up to almost nothing. Centring the feed on activities shows politics as it happens: what is being discussed, what is coming, and what came out of it, not only the final decisions.

**The benefits.**
- Keep up with parliament in a few minutes, without knowing how it works.
- See what is coming before it happens, not only afterwards.
- Procedural noise is hidden, so what matters stands out.
- Every item links straight to the official facts: the outcome and the party votes.

### 4.2 Dive deep into a party

**The idea.** An overview of the parties currently in the Tweede Kamer and their number of seats. Opening a party shows its complete voting record, newest first: every vote, procedural ones included, nothing filtered.

**The why and purpose.** The question most people actually have is "how does my party vote, and on what?". News coverage only shows a few votes. A full, unfiltered record lets anyone check a party against what they expect from it, and see the unglamorous parts of politics too: attendance, discipline and routine votes.

**The benefits.**
- Check your party's behaviour yourself, without relying on someone else's summary.
- See the full picture, not a selection that makes a party look better or worse.
- Understand the current balance of power in parliament at a glance.

### 4.3 Take part: your subjects and your opinion

**The idea.** Users can choose the subjects they care about, based on parliament's own committees (such as finance, climate or education), so the app shows what is relevant to them first. Users can also say whether they agree or disagree with a decision. Poll results are visible to everyone, shown next to the official outcome, and a user sees the result only after giving their own answer.

**The why and purpose.** Following politics is more engaging when it is about the things you care about and when you can react to it. Using parliament's committees as subjects keeps the choice official and neutral: the user decides what matters to them, not the app. The polls give people a voice and let everyone see how the public view compares with what parliament actually decided.

**The benefits.**
- A feed that fits each user's own interests, chosen by them.
- A simple way to react to what parliament decides.
- A view of where public opinion and parliament agree or differ.
- Showing results only after you answer keeps them from steering your opinion.

### 4.4 Search and filter

**The idea.** Find a specific activity or decision, for example one you heard about in the news, and narrow what you see by subject, date or outcome.

**The why and purpose.** A feed is good for keeping up, but sometimes people come with a specific question. Search and filters let them go straight to the answer instead of scrolling for it.

**The benefits.**
- Get to a specific decision or debate quickly.
- Look back at a period or subject that matters to you.
- Check a claim you heard against the official record.

## 5. Extras, if time allows

**Party members.** Show the members of parliament who belong to a party, so users can see who represents it. This shows who is in the party; it does not track how individual members vote.

**Party members activity** Show the members of parliament activities, so users can see how active party members are. This shows members of parliament that are lacking in effort.

**A party's voting pattern per subject.** Show how a party tends to vote on a subject, for example how often it voted in favour of decisions in a certain policy area. Subjects come from the official record only, never from labels the app makes up.

**Plain-language explanations.** Use AI to explain activities and decisions in plain, simple Dutch, next to the official text. These explanations are always clearly labelled as written by AI and stay neutral. Names, numbers, dates and votes are always taken from the record and never written by the AI.

## 6. What PolitiConnect is not

- It does not track how individual politicians vote; votes are shown per party.
- It does not send notifications or alerts.
- It does not offer data export or tools for advanced analysis.
- It covers only the Tweede Kamer: no Eerste Kamer, European Parliament or local government.
