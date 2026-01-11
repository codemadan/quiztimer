You are working inside an existing **Laravel + FilamentPHP** project.

## Goal (Phase 1 Only)

Build a **Quiz Timer Module** that supports multiple quiz rounds, teams, and configurable timers per round and per question. This phase focuses ONLY on **timer logic, UI, and round/team configuration** — no question bank or scoring yet.

---

## Core Requirements

### Entities / Concepts

* **Quiz**
* **Round**
* **Team**
* **Timer Configuration**

Each **Quiz** contains multiple **Rounds**
Each **Round** contains multiple **Teams**

---

### Round Types

1. **Normal Round**

   * Primary team answering gets **X seconds**
   * If question is **passed**, other team gets **Y seconds**
   * Passed questions must be visually marked as “PASSED”

2. **Rapid Fire Round**

   * Each team gets **X total seconds**
   * Continuous timer (not per question)

Each round can have **different timing values**

---

### Functional Requirements

#### Admin (Filament)

* Create/Edit Quiz
* Add multiple Rounds per Quiz
* For each Round:

  * Select Round Type (Normal / Rapid Fire)
  * Configure:

    * Time for primary team (X)
    * Time for passed team (Y) (only for Normal round)
    * Time per team (for Rapid Fire)
  * Assign Teams

#### Timer Logic

* Start timer when a question is assigned to a team
* Pause / Resume timer
* Pass question to next team

  * Switch timer duration from X → Y
  * Mark question as PASSED
* Timer must be accurate (no JS drift)

---

### UI Requirements (Filament + Livewire / Alpine)

* **Clean, modern UI**
* Large visible:

  * ⏱ Timer
  * 🏷 Team Name
* Clear indicators for:

  * Active team
  * Passed question
* Smooth transitions (Alpine.js)
* Mobile-friendly layout

---

### Technical Constraints

* Use **Filament resources & pages**
* Use **Livewire** for timer state
* Use **Alpine.js** for UI reactivity
* Avoid polling-heavy solutions
* Timer state must persist correctly on refresh

---

## Deliverables

* Database schema & migrations
* Models & relationships
* Filament Resources / Pages
* Livewire timer component
* Clean UI implementation
* Well-structured, extensible code

---

## Important

* This is **Phase 1 only**
* Do NOT implement:

  * Question bank
  * Scoring
  * User authentication logic
* Focus on **Timer, Rounds, Teams, Passing Logic**

Proceed step-by-step and explain decisions where needed.
