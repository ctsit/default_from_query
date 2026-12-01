# Testing Default From Query

This module has no automated test suite. Use the steps below to verify correct behavior on a live REDCap instance.

## Prerequisites

- The module is installed and enabled at the system level (see README.md).
- You have REDCap Admin access.

---

## Test 1: Auto-incrementing visit number within a single project

This test verifies that the `next_visitnum` query correctly suggests the next sequential visit number for a record, starting at 1 for new records and incrementing with each saved visit.

### Setup

1. In REDCap, create a new project by importing `examples/DefaultFromQueryTest.REDCap.xml` via **New Project > Upload a REDCap project XML file**.
2. Enable the Default From Query module for this project via **Manage External Modules**.
3. Open the module's project configuration and add a query entry:
   - **Query Name:** `next_visitnum`
   - **SQL:** paste the contents of `examples/one_project.sql`
   - Leave additional project ID fields blank.
4. Save the configuration.

### Test 1a: New record starts at visit number 1

1. Create a new record in the project.
2. Open the **Header** form for the first instance.
3. Verify that the visit number field is pre-populated with **1**.

### Test 1b: Second visit for an existing record suggests visit number 2

1. Open the project and navigate to the **Record Home Page** for an existing record (e.g., record `1`).
2. Add a new instance of the repeating instrument by clicking **Add new**.
3. Open the **Header** form for the new instance.
4. Verify that the visit number field is pre-populated with **2**.
5. Fill in any required fields and save the form.

### Test 1c: Visit number increments on subsequent visits

1. Repeat the steps in Test 1b — add another new instance for the same record and open the **Header** form.
2. Verify the suggested visit number is now **3**.
3. Repeat as desired; the suggested value should increment by 1 each time.

---

## Test 2: Auto-incrementing visit number across two projects

This test verifies that the `next_visitnum` query correctly suggests the next sequential visit number when visit history spans two REDCap projects. The suggested visit number must be one greater than the highest visit number found in either project.

### Setup

This test builds on the project created in Test 1 (referred to below as **Project 1**).

1. Create a second REDCap project by importing `examples/DefaultFromQueryTest.REDCap.xml` again via **New Project > Upload a REDCap project XML file**. This is **Project 2**.
2. Note the **Project ID** of Project 2 (visible next to the project title).
3. In **Project 2**, navigate to the **Record Home Page** for record `102`.
4. Open an existing instance of the **Header** form (or create one if none exists) and manually set the visit number to **5**. Save the form.

### Reconfigure the query in Project 1

1. In **Project 1**, open the Default From Query module configuration.
2. Add a new query entry named `next_visitnum_two_projects`:
   - **SQL:** paste the contents of `examples/two_projects.sql`
   - **Additional Project ID 1 (pid1):** enter the Project ID of **Project 2**
3. Save the configuration.

### Test 2a: Visit number for record 102 reflects the maximum across both projects

1. In **Project 1**, navigate to the **Record Home Page** for record `102`.
2. Confirm that any existing instances of the **Header** form show only visit numbers lower than **5**.
3. Add a new instance of the repeating instrument by clicking **Add new**.
4. Open the **Header** form for the new instance.
5. Verify that the "Visit Number (using a query of two projects)" field is pre-populated with **6** — one greater than the value of **5** recorded in Project 2.

---

## Test 3: Surveys

This test verifies that `@DEFAULT-FROM-QUERY` fills fields on survey pages, but only for queries a REDCap administrator has allowed on surveys, and that a non-admin's edit to such a query suspends its survey use until an administrator re-approves it.

The **Header** instrument is already enabled as a survey in `examples/DefaultFromQueryTest.REDCap.xml`. It is the first instrument in the first event, so it has a public survey link.

### Prerequisites

- **Project 1** from Test 1, with the `next_visitnum_two_projects` query from Test 2.
- A second REDCap user who is **not** a REDCap administrator and has **Project Design and Setup** rights in Project 1 (needed for Test 3f).

### Setup

1. As a REDCap administrator, open the Default From Query module configuration in **Project 1**.
2. Add a new query entry:
   - **Query Name:** `survey_queries_extant_records`
   - **SQL:** paste the contents of `examples/survey_queries_extant_records.sql`
   - Tick **Allow on survey pages**.
3. Tick **Allow on survey pages** for the `next_visitnum` and `next_visitnum_two_projects` entries too.
4. Save the configuration. Saving as an administrator is what approves these queries for survey use.

### Test 3a: Public survey for a new record

1. Go to **Survey Distribution Tools** and copy the **Public Survey URL**.
2. Open the URL in a private/incognito browser window.
3. Verify:
   - "Visit Number" (`visitnum`) shows **1**, and "Visit Number (using a query of two projects)" (`visitnum_2`) shows **1**. These queries look up the current record, which doesn't exist yet.
   - "Visit Number (survey queries extant records…)" (`visitnum_3`) shows **2**. Records 101 and 102 both hold `visitnum_3` = 1.
4. Submit the survey.

### Test 3b: Public survey value increments

1. Open the Public Survey URL again in a new private window.
2. Verify `visitnum_3` now shows **3**. Do not submit.

### Test 3c: Survey for an existing record

1. Log in normally and open the **Record Home Page** for record `101`.
2. Add a new instance of the repeating **UDS-Visit** event and open its **Header** form.
3. From the **Survey options** menu, choose **Open survey**.
4. Verify that `visitnum` shows **2** (record 101 already has visit 1) and that `visitnum_3` shows one more than the highest `visitnum_3` in the project.

### Test 3d: Saved values are not overwritten

1. Open the **Header** form for record `101` in the **Non-UDS data** event.
2. From the **Survey options** menu, choose **Open survey**.
3. Verify the saved values are unchanged: `visitnum`, `visitnum_2` and `visitnum_3` all show **1**.

### Test 3e: Queries not allowed on surveys do not run

1. As an administrator, untick **Allow on survey pages** for `survey_queries_extant_records` and save.
2. Open the Public Survey URL in a new private window. Verify `visitnum_3` is **empty**.
3. In data entry, add a new record and open **Header**. Verify `visitnum_3` is still filled in.
4. Re-tick **Allow on survey pages** for `survey_queries_extant_records` and save.

### Test 3f: A non-admin edit suspends survey use

1. Log in as the non-admin user and open the Default From Query module configuration in Project 1.
2. Change the **Query Name** of `survey_queries_extant_records` to `survey_queries_extant_records_v2` and save. (Non-admins cannot see or change the SQL or the **Allow on survey pages** box, but they can change the name and the additional project IDs.)
3. In the Online Designer, update the `visitnum_3` action tag to `@DEFAULT-FROM-QUERY='survey_queries_extant_records_v2'`.
4. Verify that a yellow **Default From Query** warning naming `survey_queries_extant_records_v2` appears on the **External Modules** page and in the **Online Designer**.
5. Verify that the project **Logging** page has a "Default From Query: survey use suspended" entry.
6. Open the Public Survey URL in a new private window. Verify `visitnum_3` is **empty**.
7. In data entry, add a new record and open **Header**. Verify `visitnum_3` is still filled in, because the approval only gates survey use.
8. Log in as a REDCap administrator, open the module configuration, review the query, and save.
9. Verify the warning is gone and that a new public survey fills `visitnum_3` again.

Repeat steps 1–9 with a change to **Additional Project ID 1** on `next_visitnum_two_projects` and check `visitnum_2` instead.
