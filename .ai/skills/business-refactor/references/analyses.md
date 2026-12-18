# The three analyses

Read the requirements first: the specs in `docs/superpowers/specs/` (newest wins where they disagree), the current request, and the business wording in tests. Then read the code that carries the rules: models, actions, services, jobs, policies, validation, and the migrations that shape the data. Read `git log` for the files involved: a rule patched again and again, or fixes that had to touch many places at once, marks where to look hardest.

Use the domain's own words. Every problem needs one concrete example (named people, dates, amounts) and evidence: the requirement's source, `path:line`, and commit hashes.

## Running example

The example is generic, from no project. Requirements arrived in five batches:

1. Each employee has 14 days of annual leave, deducted when a request is approved.
2. A rejected request gives its days back.
3. An approved request can be cancelled, which gives its days back.
4. Up to 5 unused days carry over to next year.
5. A request may span the new year.

The code keeps a `remaining_days` number that approval, rejection, cancellation, the year-end job and the year-split logic each add to or subtract from.

## 1. Invariant Analysis

An **invariant** is a statement the requirements say must always hold, whatever happens and in whatever order. Collect them, including those the requirements only imply: "remaining leave for a year = that year's quota + days carried in − approved days falling in that year", "a customer is found by any of their numbers", "an invoice's balance is never negative".

For each invariant, find every operation that can affect it, including operations from other batches, and report:

- **Violated:** some sequence of operations breaks it. Show the sequence. In the example: Lee takes 3 days in December, the year-end job carries over the remaining 5, then Lee cancels the December leave in January. The 3 days return to this year's balance, which now exceeds the cap.
- **Scattered:** it is not held in one place. Each operation keeps its own share of it, so every new operation must remember all of it. In the example, five operations each adjust `remaining_days`.

An invariant held in one place and preserved by every operation is not a problem.

## 2. Domain Model Analysis

Check the concepts themselves:

- **Homonym:** one word with different meanings in different places. Example: "customer" means a company in sales and a contact person in support, so reports never agree.
- **Duplicate concept:** two concepts that are the same thing in business terms. Example: two plan types that differ only in a seat count. Report it only with an example showing they behave identically; two concepts that merely look alike, such as a sale and a refund, are not duplicates.
- **Wrong boundary:** a concept that holds two jobs, or a job split across concepts. Example: one table records both "which numbers belong to whom" and "which customers might be the same person", so merging customers loses a number.
- **Misplaced rule:** a rule owned by a concept that should not decide it. Example: a plan's price computed inside the order, so a price change means editing orders.
- **Event modelled as replacement:** a change to a thing recorded as deleting it and creating a new one, so everything linked to it must be moved. Example: rescheduling done as cancel plus a new booking.

## 3. Accidental Complexity Analysis

Complexity the requirements do not need:

- **Detour:** a flow that takes many steps or states to reach a result the requirements reach directly.
- **Special-case accretion:** a rule carrying a growing set of "if … then handle separately" branches, each added by a later batch.
- **Shotgun surgery:** adding one case means editing many old places. In the example, a sixth kind of leave adjustment would mean another edit to `remaining_days` logic.
- **Dead rule:** a rule still in force that no current requirement needs, often left from a removed feature. Example: "trial users cannot export" after the free trial was dropped.

**Essential complexity** is complexity the business itself has: a tax rule with many rates, a legal approval chain. When the requirements alone, with no earlier design, would need it, it is essential: do not report it.

## What is not a problem here

- UI, wording, purely technical bugs, tooling.
- A remedy. Describe what is wrong and where, never what to build instead.
