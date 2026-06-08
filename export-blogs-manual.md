# Blog Export Script — User Manual

## Setup

Upload `export-blogs.php` to the **WordPress root** (same folder as `wp-load.php`).

---

## Running the Script

**Via browser**
```
https://yourdomain.com/export-blogs.php
```
CSV downloads automatically.

**Via CLI (SSH)**
```bash
php /path/to/wordpress/export-blogs.php
```
CSV is saved in the same folder as the script.

---

## Output

| | |
|---|---|
| **File name** | `blog-export-YYYY-MM-DD.csv` |
| **Encoding** | UTF-8 with BOM (opens correctly in Excel) |
| **Sort order** | Title A → Z |
| **Post statuses** | publish, draft, pending, private, future |

### Columns

| Column | Description |
|---|---|
| Blog URL | Full permalink of the post |
| Title | Post title |
| Meta Title | Yoast SEO meta title |
| Meta Description | Yoast SEO meta description |
| Published Date | Original publish date |
| Updated Date | Last modified date |
| Category | Comma-separated category names |
| Status | publish / draft / pending / private / future |

---

## Large Sites

Processes posts in batches of 500 — safe for sites with lakhs of entries. Memory stays flat regardless of total post count.

---

## Cleanup

**Delete `export-blogs.php` from the server after use** — the script has no authentication check and gives direct database access to anyone who visits the URL.
