# Coupon Import/Export - Quick Start Guide

## Installation

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate via **WordPress Admin → Plugins**
3. Access via **WordPress Admin → Coupon IO**

## Exporting Coupons

### Basic Export
1. Go to **Coupon IO**
2. Click **Export CSV**
3. File downloads automatically

### Filtered Export
1. Select a store from the dropdown
2. Uncheck columns you don't need
3. Click **Export CSV**

## Importing Coupons

### Prepare Your CSV

**Minimum Required:**
```csv
title
20% Off Nike Shoes
Free Shipping Deal
```

**Recommended Format:**
```csv
title,store,categories,coupon_type,coupon_code,expiration_date
20% Off Nike Shoes,Nike,"Clothing & Accessories,Shoes",Coupon,NIKE20,2025-12-31
Free Shipping,Adidas,"Clothing & Accessories",Deal,,2025-06-30
```

### Import Steps
1. Go to **Coupon IO**
2. Click **Choose File**
3. Select your CSV
4. Click **Import CSV**
5. Review the success message

## Common Use Cases

### Update Existing Coupons
1. Export coupons (includes IDs)
2. Edit the CSV file
3. Re-import with IDs intact
4. Coupons will be updated

### Bulk Create New Coupons
1. Create CSV without `id` column
2. Include all required fields
3. Import the file
4. New coupons are created

### Add Categories to Existing Coupons
1. Export with ID column
2. Add/edit the `categories` column
3. Re-import
4. Categories are updated

## Tips & Tricks

### Multiple Categories
Use commas to separate:
```csv
categories
"Clothing & Accessories,Women's Clothing,Sale"
```

### Date Formats
All these work:
- `2025-12-31` (recommended)
- `31/12/2025`
- `20251231`

### Featured Coupons
Use `1` for featured, `0` for not featured:
```csv
is_featured
1
```

### Post Status
- `publish` - Live on site
- `draft` - Not visible
- `pending` - Awaiting review

## Troubleshooting

**Problem:** Categories not importing  
**Solution:** Make sure you're using the correct category names from your WordPress Categories list

**Problem:** Dates not working  
**Solution:** Use `YYYY-MM-DD` format (e.g., `2025-12-31`)

**Problem:** Special characters breaking CSV  
**Solution:** Wrap fields in quotes:
```csv
"Description with, comma","Category 1,Category 2"
```

## Field Reference

| Field | Required | Example | Notes |
|-------|----------|---------|-------|
| `title` | ✅ Yes | `20% Off` | Coupon title |
| `id` | ❌ No | `123` | For updates only |
| `store` | ❌ No | `Nike` | Auto-creates if missing |
| `categories` | ❌ No | `Clothing,Shoes` | Comma-separated |
| `coupon_type` | ❌ No | `Coupon` or `Deal` | Type of offer |
| `coupon_code` | ❌ No | `SAVE20` | Actual code |
| `expiration_date` | ❌ No | `2025-12-31` | When it expires |
| `is_featured` | ❌ No | `1` or `0` | Featured flag |
| `status` | ❌ No | `publish` | Post status |

## Support

For issues, check:
1. CSV file format is correct
2. Required `title` column exists
3. Date formats are valid
4. Category names match WordPress

---

**Need more help?** See the full README.md for detailed documentation.
