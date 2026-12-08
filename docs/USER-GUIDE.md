# School Clinic: user guide

Open the system in any browser at the address your administrator gave you (for example `http://clinic.local`) and sign in. The screen opens in **dark mode**; the sun/moon button at the top switches to light mode and the choice is remembered on that computer.

Press **/** to search for a student or a page. Press **?** to see the keyboard shortcuts (**Alt+N** sign in a student, **Alt+Q** queue, **Alt+P** patients, **Alt+D** dashboard). The **bell** shows what needs attention: low stock, expiring drugs, overdue follow-ups, long sick bay stays.

You are signed out automatically after a period without activity. Always sign out when you leave the computer.

---

## School nurse and doctor

### A student arrives
1. **Clinic › Sign in a student** (or **Alt+N**). Type any part of the name, admission number or clinic number. A red **ALERT** tag means a severe allergy or serious condition.
2. Pick the complaint (one tap for common ones), who sent the student, and the priority. **Emergency** goes to the top of the queue immediately.
3. If you are writing up a paper sheet after a power cut, tick **Entering this visit later** and give the real arrival time.

### The queue
**Clinic › Visit queue** lists everyone waiting: emergencies first, then urgent, then routine, longest wait first. It refreshes by itself every 20 seconds. Click **Call in** to start triage.

### The visit screen
Everything for one visit is on one page, top to bottom:
* **Red banner**: allergies, serious conditions and the emergency contact appear on every screen of an at-risk student.
* **Triage and vital signs**: type the readings. A value outside the normal range **for that student's age** turns red as you type, with the normal range shown. Weight and height update the student's record.
* **Consultation notes**: history, examination and SOAP. Notes are **never overwritten**. To correct one, press **Amend**, give the reason, and the original is kept as history. A doctor can **Review and sign** a nurse's note.
* **Diagnosis**: tap a common diagnosis or search by name or ICD-10 code.
* **Rapid tests** and **Treatment given**: record the malaria RDT, urinalysis, dressings, injections.
* **Prescriptions**: **Prescribe** opens a screen that checks every drug against the student's **allergies**, **duplicate drugs** and the **safe dose for their weight**. Dosing templates (for example the malaria course by weight) fill in a prescription with one tap. If you must prescribe despite a warning, write the clinical reason; it is recorded against your name.
* **Outcome**: back to class, rest in hostel, admit to sick bay, send home, or refer. Add a follow-up date and the system reminds you if the student does not come back.
* **Quick actions** (right): excuse slip, contact parent (logged), injury report, record an emergency, record a vaccine.

### Sick bay
**Sick bay › Bed board** shows every bed. Click a free bed to admit, or an occupied bed to open the chart. Record observations at the interval you set (the board warns when one is overdue), schedule medication, write the **Shift handover** at change of shift, then **discharge** with a summary.

### Emergencies
**Emergency › Protocols** has step-by-step guidance for asthma, sickle cell crisis, seizure, anaphylaxis, fracture, fainting and burns. **Record an emergency** shows the student's allergies, conditions, medicines and who to phone the moment you pick them.

### Referrals
From the visit, **Refer to hospital**. Choose the hospital, urgency, transport and escort; the clinical summary is pre-filled. Print the letter. When the hospital replies, record the result and attach their report.

---

## Laboratory

* **Ordering tests:** on the visit screen press **Order tests** in the Laboratory section (or *Laboratory, New request* and pick the student). Tick the tests, mark **Urgent** if needed, add clinical notes, send.
* **The queue:** *Laboratory, Waiting and results* lists requests, urgent first. Open one, press **Sample collected** when the sample is taken, type each result and **Save results**. Numbers are checked against the normal range and shown as **Low** or **High**; choice answers (for example Positive or Negative) that differ from the normal answer show as **Abnormal**; for free-text tests tick *Mark as abnormal* if needed. The request completes by itself when every test has a result.
* **Results:** they appear on the visit, in the student's **Laboratory** tab, and can be printed as a result slip on the school letterhead.
* **Adding tests:** the administrator opens *Administration, Master lists, Laboratory tests*, adds the test, how its result is entered, the unit and the normal range.
* The **Laboratory scientist** role sees the laboratory queue and student names, but no clinical notes.

## Pharmacist / store keeper

* **Dispensing queue**: open a prescription, check the allergy alerts, and dispense. Stock is taken from the **earliest-expiry batch first**; **expired and quarantined batches are never used**. Print the drug label.
* **Receive stock**: supplier, invoice, then each item with batch number, expiry date, quantity and cost.
* **Stock overview** and **Batches and expiry**: balances, items below reorder level, batches about to expire. **Write off expired** removes expired stock with a recorded reason.
* **Stock-take**: start a count, enter what is on the shelf, review the variances, finalise. Adjustments are posted automatically.
* **Requisitions**: build a purchase request (one button fills it from low-stock items) and submit it for approval.
* **Medication round**: doses due for boarders and sick bay patients; mark each **Given**, **Missed** or **Refused** (with a reason).

---

## Records officer
**Patients › Register a patient**, or **Import from Excel / CSV** (download the template first; you see a checked preview before anything is saved). Keep **guardian phone numbers** up to date; the clinic depends on them in an emergency. At the start of a session use **Class promotion**; final-year students are archived, never deleted. You see demographics and guardians only, not medical notes.

## Principal and vice principal
The dashboard and **Reports** show **anonymised** summaries: no names or clinical notes. **Who is in sick bay** lists admitted students with length of stay. You can approve **requisitions**.

## House masters and class teachers
**Class notices** list students from your class or house who were seen at the clinic, whether they returned to class or went home, and any excuse slip. No diagnosis is shown.

---

## Checking that a document is genuine

Anyone holding a printed report, letter, slip or card can scan the **QR code** at the top right of the letterhead with a phone camera, or open `/verify` on the clinic system and type the code printed under it. The page says whether the document is genuine, what it is, its reference number, who issued it and when. Compare those details with the paper. It never shows medical information, and shows only the student's initials.

If a document was printed by mistake, the administrator opens *Administration, Issued documents*, finds it and presses **Withdraw**. People who scan it afterwards are told not to rely on it.

## Administrator
* **Staff accounts**: add staff, set the role, suspend or reset a password. A temporary password is shown **once**.
* **Roles and permissions**: tick what each role may do.
* **School and clinic settings**: school name, logo and letterhead; alert thresholds; password and sign-out rules; vital-sign normal ranges by age; sick bay wards and beds.
* **Master lists**: classes, arms, houses, hostels, sessions, terms, diagnoses, complaints, vaccines. Items already used are turned off, not deleted.
* **Duty roster**: who is on duty each day.
* **Audit log**: who viewed, changed, printed or exported what, and when.
* **Backups**: confirm the last backup is recent; take one before a class promotion; test a restore occasionally.
* **Privacy and retention**: who may open counselling and reproductive-health visits; the confidentiality notice; records past their retention period.

---

## Good habits
1. Check the **red banner** before treating or prescribing.
2. Never share a login. Everything you do is recorded under your name.
3. Correct mistakes with **Amend**, not by deleting.
4. Keep a stack of **Printable forms** by the door for power cuts.
5. Make sure the daily backup goes to a **second drive**.
