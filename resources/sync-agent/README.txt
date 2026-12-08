POINT MEMBER SYNC
=================

Sends this store's Quinos POS customers, staff and point transactions to
Point Member, so balances in the member app stay up to date. It only reads
the POS database: nothing in the POS is changed.

INSTALL (on the POS computer)
1. Install XAMPP (PHP 7.4 or newer) and start Apache in the XAMPP Control Panel.
   Tick "Service" for Apache so it starts with Windows.
2. Unzip this folder to  C:\xampp\htdocs\pointmember-sync
3. Open  http://localhost/pointmember-sync/  in a browser ON THIS COMPUTER.
   (It has no login, so it only opens on this computer.)
4. Enter the POS MySQL login, pick the POS database, Save and test.
5. On the dashboard: Install task (or right-click install-task.bat ->
   Run as administrator), choose how often to sync, and Switch on.

GOOD TO KNOW
- Only new or changed rows are sent. Point Member stores each row under its
  POS id, so nothing is ever duplicated, even after a Full resync.
- Logs: dashboard, or data\logs\YYYY-MM-DD.log (kept 30 days).
- data\preset.php holds this store's secret key. Don't share it. If Point
  Member makes a new key, download the zip again and copy only
  data\preset.php over the old one (settings are kept).
- Command line: C:\xampp\php\php.exe sync.php --force  (sync now)
- To stop: Switch off on the dashboard, or run uninstall-task.bat as administrator.
