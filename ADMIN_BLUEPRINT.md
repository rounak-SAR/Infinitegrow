# InfiniteGrow Club - Admin Panel & Business Architecture Blueprint

This document outlines the detailed structure, requirements, and step-by-step workings needed to upgrade the **InfiniteGrow Club** admin panel into a fully-fledged Crypto, Trading, and Stocks investment platform, drawing inspiration from the Avenexture architecture.

---

## 1. Core Objectives & Features
To pivot the platform towards Trading and Crypto, the admin panel needs to evolve from handling simple "deposits" to managing **Investment Packages / Staking Contracts**. 

The system must handle three primary income streams automatically:
1.  **Daily Trading ROI:** A fixed or variable daily percentage paid on active investments.
2.  **Level/Hierarchical Commissions:** A multi-tier commission paid to sponsors based on their downline's daily trading profits.
3.  **Binary Matching Bonus:** The existing 1:1 matching bonus based on team volume.

---

## 2. Database Modifications Required
Before building the UI, the backend database requires new structures to support trading logic:

*   **`packages` (Table):** To define trading bots or staking tiers (e.g., Starter Bot: $50-$500, yields 1% daily for 100 days).
*   **`user_investments` (Table):** To track exactly when a user bought a package, the active amount, the daily return rate, and the expiration date.
*   **`daily_roi_logs` (Table):** To keep an audit trail of every daily profit credited to users.
*   **Update `users` (Table):** Add fields for `crypto_wallet_address` (e.g., BEP20 USDT address) and `total_active_stake`.

---

## 3. Proposed Admin Panel Structure (Navigation)

The admin panel menu should be restructured into the following logical groups:

### 📊 1. Dashboard (Home)
*   **Live Statistics Widgets:**
    *   Today's Joinings & Total Active Members.
    *   Total USDT/Crypto Staked across the platform.
    *   Total Daily ROI Distributed (Today).
    *   Total Income Wallets Balance.
*   **Charts:** Visual graphs showing daily investment volume vs. daily payout volume.

### 💼 2. Trading & Staking Management
*   **Manage Packages:** Create, edit, or disable investment plans (e.g., "Gold Crypto Bot - 1.5% Daily").
*   **Active Stakes:** View a list of all currently active investments by users.
*   **Set Live Token/Crypto Rate:** If using a custom token (like ATL), a page to manually update its USD value.

### 👥 3. Member & Network Management
*   **View All Members:** Search by username, email, or wallet address.
*   **Tree View & Level View:** Visual representations of the binary tree and the unilevel generation tree.
*   **Manage KYC (Optional):** Approve/Reject user ID verification for crypto compliance.

### 💰 4. Financials & Payouts
*   **Fund Requests (Deposits):** Approve incoming Crypto/UPI payments to credit users' deposit wallets.
*   **Manage Withdrawals:** 
    *   Pending Crypto Withdrawals (shows user's BEP20 address and requested amount).
    *   Approved/Rejected History.
*   **Payout Reports:** Detailed logs of Daily ROIs, Direct Referrals, Level Incomes, and Binary Matches.

### ⚙️ 5. System Configuration
*   **Platform Settings:** Update Site Name, Minimum Withdrawal limits, etc.
*   **Commission Settings:** Dynamically change Binary % or Direct Referral %.
*   **SMTP & Email:** Email server configurations.

---

## 4. Step-by-Step Workings (The Business Logic)

Here is how the automated lifecycle of an investment will work inside the codebase:

### Step 1: User Deposit & Staking
1.  User transfers USDT/Crypto and uploads a transaction hash (TxID).
2.  Admin verifies the TxID in **Fund Requests** and approves it.
3.  User's `deposit_wallet` is credited.
4.  User selects a Trading Package and clicks "Stake/Invest". Funds move from `deposit_wallet` to active `user_investments`.

### Step 2: The Daily Trading ROI (Automation)
*   **The Cron Job:** A secure server-side script (`cron_daily_roi.php`) runs automatically at 12:00 AM every night.
*   **Action:** It loops through all active `user_investments`. If a user has $1,000 staked at 1% daily, the script credits $10 to their `income_wallet`.
*   **Logging:** It records this $10 in the ledger as "Daily Trading Profit".

### Step 3: Hierarchical Level Commissions
*   Immediately after the $10 ROI is credited in Step 2, the system looks at the user's sponsor (Level 1).
*   If the Level 1 commission is 10%, the sponsor receives $1 (10% of the $10 ROI).
*   The system then looks at the sponsor's sponsor (Level 2) and pays them the Level 2 percentage (e.g., 5% = $0.50).
*   This loops upwards for the defined number of levels (e.g., 10 or 20 levels).

### Step 4: Binary Matching Bonus
*   As soon as the initial $1,000 stake is activated (Step 1), the $1,000 volume flows up the Binary Tree (Left or Right legs).
*   The system calculates matching volume (e.g., 1000 Left, 1000 Right = Match) and instantly credits the Binary Bonus (e.g., 8%) to the qualified uplines.

### Step 5: Crypto Withdrawal
1.  User requests a withdrawal of $100 to their saved BEP20 Address.
2.  Admin sees this in **Pending Withdrawals**.
3.  Admin sends the USDT manually from their master crypto wallet to the user's wallet using the provided address.
4.  Admin clicks "Approve" in the panel, which deducts the $100 from the user's ledger and marks the transaction as completed.

---

## Summary
By combining the **Binary Engine** we have already built with a new **Automated Daily ROI Cron Script**, InfiniteGrow will perfectly replicate the enterprise-level functionality of platforms like Avenexture, specifically tailored for the Crypto and Trading niche.
