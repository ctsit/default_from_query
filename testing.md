# Testing Default From Query

This module has no automated test suite. Use the steps below to verify correct behavior on a live REDCap instance.

## Prerequisites

- The module is installed and enabled at the system level (see README.md).
- You have REDCap Admin access.

---

## Test 1: Auto-incrementing visit number within a single project

This test verifies that the `next_visitnum` query correctly suggests the next sequential visit number for a record, starting at 1 for new records and incrementing with each saved visit.

### Setup

1. In REDCap, create a new project by importing `examples/DefaultFromQueryRepeatingTest.REDCap.xml` via **New Project > Upload a REDCap project XML file**.
2. Enable the Default From Query module for this project via **Manage External Modules**.
3. Open the module's project configuration and add a query entry:
   - **Query Name:** `next_visitnum`
   - **SQL:** paste the contents of `examples/one_project.sql`
   - Leave additional project ID fields blank.
4. Save the configuration. The dialog should look like the [configuration screenshot in README.md](README.md#2-define-a-query).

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

1. Create a second REDCap project by importing `examples/DefaultFromQueryRepeatingTest.REDCap.xml` again via **New Project > Upload a REDCap project XML file**. This is **Project 2**.
2. Note the **Project ID** of Project 2 (visible next to the project title).
3. In **Project 2**, navigate to the **Record Home Page** for record `102`.
4. Open an existing instance of the **Header** form (or create one if none exists) and manually set "Visit Number (using a query of two projects)" (`visitnum_2`) to **5**. Save the form. (`examples/two_projects.sql` looks up the same field name in Project 2, so this is the field that must hold 5.)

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

## Test 3: Surveys in a longitudinal project

This test shows `@DEFAULT-FROM-QUERY` working the way surveys are typically used: a survey sent to an existing record at a follow-up event of a longitudinal project. Only queries a REDCap administrator has allowed on surveys run there, and a non-admin's edit to such a query suspends its survey use until an administrator re-approves it.

`examples/DefaultFromQueryLongitudinalTest.REDCap.xml` defines five events (**Baseline**, **Follow-Up 1** to **Follow-Up 4**), each containing the **Header** instrument, which is enabled as a survey. Records `101` and `102` have Header data at Baseline only: record 101 has visit number 1, record 102 has visit number 2.

The expected values below assume **Project 2** is as Tests 1 and 2 left it: record `102` has `visitnum_2` = 5, and record `101` has `visitnum_2` = 1.

### Prerequisites

- **Project 1** and **Project 2** from Tests 1 and 2.
- A second REDCap user who is **not** a REDCap administrator (needed for Test 3e).

### Setup

1. Create a third project by importing `examples/DefaultFromQueryLongitudinalTest.REDCap.xml` via **New Project > Upload a REDCap project XML file**. This is **Project 3**.
2. Enable the Default From Query module for Project 3 via **Manage External Modules**.
3. Add the non-admin user to Project 3 with **Project Design and Setup** rights.
4. As a REDCap administrator, open the module's configuration in Project 3 and add the same two queries as Project 1:
   - **Query Name:** `next_visitnum`; **SQL:** contents of `examples/one_project.sql`; leave the additional project IDs blank; tick **Allow on survey pages**.
   - **Query Name:** `next_visitnum_two_projects`; **SQL:** contents of `examples/two_projects.sql`; **Additional Project ID 1 (pid1):** the Project ID of **Project 2** (the same pid1 as in Project 1); tick **Allow on survey pages**.
5. Save the configuration. Saving as an administrator is what approves these queries for survey use.

### Test 3a: Survey at a follow-up event, opened by staff

1. In Project 3, open the **Record Home Page** for record `102`.
2. Click the **Header** status icon in the **Follow-Up 1** column.
3. From the **Survey options** menu, choose **Open survey**.
4. Verify:
   - "Visit Number" (`visitnum`) shows **3**: record 102's Baseline visit number (2) plus 1.
   - "Visit Number (using a query of two projects)" (`visitnum_2`) shows **6**: the larger of record 102's `visitnum_2` here (2) and in Project 2 (5), plus 1.

   ![Follow-Up 1 survey for record 102 with Visit Number 3 and 6](images/test3a_survey_prefilled.png)
5. Submit the survey.

### Test 3b: Survey link opened by a respondent who isn't logged in

1. In Project 3, go to **Survey Distribution Tools > Participant List**.
2. Choose **Header** in the **Follow-Up 2** event and copy the survey link for record `102`.
3. Open the link in a private/incognito browser window.
4. Verify `visitnum` shows **4** and `visitnum_2` shows **7**. Both now count the Follow-Up 1 response submitted in Test 3a.
5. Submit the survey.

### Test 3c: Saved values are not overwritten

1. Open the **Header** form for record `101` at **Baseline**.
2. From the **Survey options** menu, choose **Open survey**.
3. Verify the saved values are shown unchanged: `visitnum` = **1** and `visitnum_2` = **1**. Close the survey without submitting.

### Test 3d: Queries not allowed on surveys do not run

1. As an administrator, untick **Allow on survey pages** for `next_visitnum_two_projects` and save.
2. Open **Header** for record `101` at **Follow-Up 1** and choose **Survey options > Open survey**.
3. Verify `visitnum` shows **2** and `visitnum_2` is **empty**. Close the survey without submitting.
4. Open the same form as a data entry form. Verify `visitnum_2` shows **2**, because the setting only affects surveys. Leave the form without saving.
5. Re-tick **Allow on survey pages** for `next_visitnum_two_projects` and save.

### Test 3e: A non-admin edit suspends survey use

1. Log in as the non-admin user and open the Default From Query module configuration in Project 3.
2. Change **Additional Project ID 1 (pid1)** of `next_visitnum_two_projects` to the Project ID of **Project 1** and save. (Non-admins cannot see or change the SQL or the **Allow on survey pages** box, but they can change the query name and the additional project IDs.)
3. Verify that a yellow **Default From Query** warning naming `next_visitnum_two_projects` appears on the **External Modules** page and in the **Online Designer**.

   ![Warning banner naming next_visitnum_two_projects](images/survey_warning_banner.png)
4. Verify that the project **Logging** page has a "Default From Query: survey use suspended" entry.

   ![Logging entries for the pid1 change and the suspended survey use](images/test3e_logging.png)
5. Open **Header** for record `101` at **Follow-Up 1** as a survey. Verify `visitnum` still shows **2**, because that query is still approved, and `visitnum_2` is **empty**. Close the survey without submitting.
6. Log in as a REDCap administrator, open the module configuration, set pid1 of `next_visitnum_two_projects` back to the Project ID of **Project 2**, and save.
7. Verify the warning is gone and that the Follow-Up 1 survey for record `101` shows `visitnum_2` = **2** again.

### Note on public surveys

Public survey links also work for approved queries. For a new record, though, `[record-name]` is an ID REDCap has provisionally assigned to a record that isn't saved yet, so queries that look up the current record's own data, like the two above, return nothing. See the Surveys section of README.md.

---

## Test 4: Read-only Queries page

This test verifies that project designers who aren't REDCap administrators can read each query's SQL on the **Default From Query: Queries** page, and that users without design rights can't. It uses **Project 3** from Test 3.

### Prerequisites

- The non-admin user from Test 3, with **Project Design and Setup** rights in Project 3.
- A third user who is not an administrator and has **no** Project Design and Setup rights in Project 3.

### Test 4a: Designers can view the queries

1. Log in as the non-admin designer and open Project 3.
2. Verify the left-hand menu, under **External Modules**, has a **Default From Query: Queries** link. Open it.
3. Verify the page lists `next_visitnum` and `next_visitnum_two_projects`, and that each shows:
   - its SQL, matching `examples/one_project.sql` and `examples/two_projects.sql`
   - for `next_visitnum_two_projects`, **[pid-1]** with Project 2's ID and title
   - **Survey pages:** *Approved*
   - **Used by fields:** `visitnum` and `visitnum_2` respectively
4. Verify there is no way to edit anything on the page.
5. Open **External Modules → Default From Query → Configure** and verify the SQL is still hidden there.

### Test 4b: Status reflects pending approval

1. As the non-admin designer, repeat Test 3e step 2 (change pid1 of `next_visitnum_two_projects` to Project 1's ID and save).
2. On the warning banner, click **View the queries**. Verify `next_visitnum_two_projects` shows **Pending administrator approval**.

   ![Queries page showing next_visitnum_two_projects pending administrator approval](images/test4b_pending.png)
3. As an administrator, set pid1 back to Project 2's ID and save. Reload the Queries page and verify it shows **Approved** again.

### Test 4c: Users without design rights can't view the page

1. Log in as the user without design rights and open Project 3.
2. Verify the **Default From Query: Queries** link is not in the left-hand menu.
3. Paste the Queries page URL copied in Test 4a into the browser. Verify the page says "You do not have permission to access this page." and shows no queries. (REDCap blocks the page before the module's own access check runs.)
