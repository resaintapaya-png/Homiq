# HOMIQ demo walkthrough

A guided tour of the seeded demo, for staff and then for a tenant. It takes about 20 minutes. Each step says what to do and what you should see.

**Before you start:** run `php artisan migrate:fresh --seed` for a clean demo, then open the app (http://homiq.test or `php artisan serve`). Every password is `password`.

The demo is built relative to **today**, so dates and some totals depend on the day you run it. The people, rooms and events are always the same. In short:

- **12 rooms** on three floors: singles, doubles and 4-bed rooms. **Room 304** is closed for repainting, and **rooms 202 and 301** each have one free bed.
- **23 current tenants, 6 former tenants and 2 applicants** who haven't moved in (Trisha Valdez and Noel Garcia).
- **Six months of bills.** Most are paid on time, a few are paid late, and some are partly paid. **Kevin Navarro** is two months behind.
- **The history includes** a rate change (room 101), a transfer (Lovely Garcia, from 202 to 204), a move-out settled with the deposit (Mae Villareal) and recent move-ins (Renz Salazar, Jerome Castillo).
- **13 maintenance requests**, some open, some in progress and some resolved.

---

## Part 1: The owner's view (`admin@homiq.test`)

### 1. The dashboard
Sign in as `admin@homiq.test`.

**Expect:** the **Dashboard**, with 23 of 25 beds taken (room 304's bed doesn't count while it's closed). On the **room board**, 304 reads *Closed*, 202 and 301 read *Has vacancy* with one empty bed dot, and the other rooms read *Full*. The **Overdue bills** list includes Kevin Navarro, and **Moves in the last 30 days** shows the recent arrivals and Mae's move-out. Under each chart, **Show as table** lists the exact figures.

### 2. A locked-in rate
Open **Rooms → 101 Garden Room**.

**Expect:** the rate is **₱5,800.00** a month, raised three months into the history. Its tenant, **Patricia Gomez**, still shows **₱5,500.00**, the rate when she moved in, and her bills charge ₱5,500.00 rent. Rate changes only apply to new move-ins.

### 3. A move-in, and a full room
Open **Tenants**, filter by **Not moved in**, open **Trisha Valdez** and choose **Move in**.

**Expect:** the room list offers only open rooms with a free bed (202 and 301), and the deposit fills in with the chosen room's rate. Choose **202** and today's date, then confirm. Trisha is now *Current*, and on the dashboard room 202 reads *Full* with 24 of 25 beds taken. Generate this month's bills again (step 7 shows how) and she gets one bill; if she moved in after the 1st it is prorated, and its note says how many days it covers.

To see how a full room is handled, open **Rooms → 303**: it has no **Move a tenant in** button, and 303 isn't offered when you move **Noel Garcia** in. If two staff try for the last bed at once, the second is told *"Room 303 is full. Choose a room with a free bed."*

### 4. Move-out is blocked while money is owed
Open **Kevin Navarro** (room 103) and choose **Move out** with **Refunded**.

**Expect:** the form lists his unpaid bills. Confirming is refused: *"Kevin Navarro still owes ₱… Collect it first, or apply the deposit to the balance."* His deposit is ₱3,300.00, less than he owes, so **Applied to balance** is refused too. Cancel, so Kevin stays for the next steps.

For a move-out that went through with the deposit, open **Mae Villareal** (under **Former**). Her stay notes say **₱2,500.00 of the deposit paid the remaining bills, and ₱800.00 is to be returned**. Her last bill shows a *Deposit applied* payment.

### 5. A transfer
Open **Lovely Garcia**.

**Expect:** two stays. One is in **202**, with the deposit *Carried to next room* and the note "Transferred to room 204". The current one is in **204**, at that room's ₱4,200.00 rate, with the same ₱3,300.00 deposit held.

### 6. Record a payment
Open **Billing**, set **Month** to *All months*, choose **Overdue**, and open **Andrea Villanueva's** previous-month bill.

**Expect:** the bill is *Overdue*. It shows rent, electricity (the kWh reading is in the note), water, ₱2,000.00 already paid by GCash, and the balance. **Charges** reads *"Locked because this bill has payments."* In **Record a payment**, try an amount above the balance: it's refused with *"That is more than the … balance on …"*. Record the exact balance by **Cash** and the bill turns **Paid**.

### 7. Generate next month's bills
On **Billing**, pick next month in the **Month** filter, then press **Generate *Month* bills** and confirm.

**Expect:** *"Created 24 bills for …"* (23 tenants plus Trisha, if you did step 3), each with rent only and due on the 5th. Press it again: *"Every current tenant already has a … bill."* No duplicates are created. Open one of the new bills, add **electricity** and **water**, and **Save charges**: the total updates. Charges stay editable until the first payment.

### 8. Maintenance
Open **Maintenance**.

**Expect:** a board with **Open**, **In progress** and **Resolved** columns, urgent requests first. Open **Water heater trips the breaker** (room 201, *In progress*) and choose **Mark resolved** without a note: you're asked to say what was done. Add a note ("Replaced the heater's thermostat") and resolve it. It moves to *Resolved*, and Sofia Ramos will see the note.

Use **Log a request** for room 301 to report a problem as staff. Choosing a room lists only the tenants living in it.

### 9. Reports
Open **Reports**.

**Expect:**
- **Collections:** this month's payments by day and payment method, with totals. If a deposit was applied in the range, a line below the table says so, and it isn't counted as money received.
- **Unpaid balances:** every tenant who owes, how much of it is overdue and their oldest due date. Kevin Navarro, Kristine Lim and Andrea Villanueva are on it.
- **Statement of account:** pick Andrea Villanueva to see her bills and payments with a running balance. **Print** gives a clean page without the menu.

### 10. Admin-only actions
Open **Staff accounts**.

**Expect:** your own account has no **Deactivate** button, so an admin can't lock themselves out. Marivic Santos is the only admin, so changing her role is also refused.

Sign out and sign in as **`staff@homiq.test`**. **Expect:** no *Staff accounts* in the menu, and opening `/staff` directly shows a "No access" page. On room 101 there's no **Change rate** or **Close room**, and tenant pages have no **Delete**. Staff do everything else.

---

## Part 2: The tenant's view (`tenant@homiq.test`)

Sign in as `tenant@homiq.test`, ideally on a phone or a narrow browser window.

### 11. Home
**Expect:** a greeting for **Andrea**, then her **current balance** (last month's unpaid remainder plus this month's bill) with a red note that a bill is past due. **Was due** gives last month's due date. **Your room** shows Room 203, which she shares with one roommate, and her ₱4,200.00 rate. Below that: her latest bills and her open request, **Bathroom faucet keeps dripping**.

### 12. Bills, payments and statement
Open **Bills**.

**Expect:** four or more paid bills, one *Overdue* (partly paid) and one *Unpaid* for this month. Open the partly paid one: the charges, the ₱2,000.00 GCash payment and the balance. **Payments** lists every payment with a total. **Statement of account** prints her full history.

### 13. Report a problem
Open **Requests → Report a problem**. Choose a priority (each level says when to use it), describe the problem and press **Send request**.

**Expect:** the request appears as *Open*, and staff see it on their maintenance board. Andrea can follow its status but can't change it.

### 14. Privacy
Andrea can only see her own records. Change the address of one of her bills (`/portal/bills/{number}`) to another number, such as `/portal/bills/7`, which is Kevin's.

**Expect:** a "No access" page. Opening `/dashboard` as a tenant is refused the same way.

---

## Resetting

Run `php artisan migrate:fresh --seed` at any time to rebuild the demo from scratch, with dates moved to today.
