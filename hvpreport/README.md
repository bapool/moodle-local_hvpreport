# HVP Student Results Report Plugin

**Version: 1.2-beta**  
**Copyright: 2025 Brian A. Pool**  
**License: GPL v3 or later**

## Overview
This local plugin adds a comprehensive student results report to H5P (HVP) activities in Moodle. Teachers can view all students' attempts, scores, and progress in one place.

## Features
- View all students enrolled in a course with their H5P activity results
- **Filter by group** - Select a specific group to view only those students
- See number of attempts per student
- Display percentage and score for each student  
- Show timestamp of last attempt
- Click through to detailed individual student results
- Automatically adds "View Student Results" link to HVP activity settings menu

## Installation Instructions

### Step 1: Create the plugin directory
```bash
mkdir -p /var/www/html/local/hvpreport
mkdir -p /var/www/html/local/hvpreport/lang
mkdir -p /var/www/html/local/hvpreport/lang/en
```

### Step 2: Upload the plugin files
Upload these files to the following locations on your server:
- `version.php` → `/var/www/html/local/hvpreport/`
- `report.php` → `/var/www/html/local/hvpreport/`
- `lib.php` → `/var/www/html/local/hvpreport/`
- `local_hvpreport.php` → `/var/www/html/local/hvpreport/lang/en/`

### Step 3: Set proper permissions
```bash
chown -R root:root /var/www/html/local/hvpreport
chmod -R 755 /var/www/html/local/hvpreport
```

### Step 4: Install the plugin
1. Log in to your Moodle site as an administrator
2. Go to: Site administration → Notifications
3. Moodle will detect the new plugin and prompt you to install it
4. Click "Upgrade Moodle database now"
5. Confirm the installation

## Usage

### For Teachers:
1. Navigate to any H5P activity in a course
2. Look for the settings gear icon (⚙️) in the top right corner
3. Click on "View Student Results" in the menu
4. **Use the group dropdown** (if groups exist) to filter by a specific group or view all students
5. You'll see a table showing:
   - Student names and emails
   - Number of attempts
   - Percentage score
   - Raw score (e.g., 15/15)
   - Date/time of last attempt
   - A "View Details" button to see individual attempt details

### Permissions
Teachers and course managers with the `mod/hvp:viewallresults` capability will automatically have access to this report.

## What Data is Displayed

The report shows:
- **Student Name**: Full name of the student
- **Email**: Student's email address
- **Attempts**: Total number of times the student has attempted the H5P activity
- **Gradebook Score**: The final score from the Moodle gradebook (as a percentage)
- **Last Attempt**: Date and time when the gradebook was last updated for this student
- **Actions**: "View Details" button linking to the detailed individual results page

**Note:** The plugin displays the gradebook score, not the raw xAPI score. This matches what appears in your course gradebook.

## Database Tables Used

This plugin reads from existing HVP module tables:
- `hvp` - H5P activity instances
- `hvp_xapi_results` - Student attempt data (xAPI results)
- `user` - User information
- `course` - Course information

**Note**: This plugin does NOT create new database tables. It only reads existing data stored by the HVP module.

## Troubleshooting

### "View Student Results" link doesn't appear
- Make sure you're logged in as a teacher or have `mod/hvp:viewallresults` capability
- Clear your Moodle caches: Site administration → Development → Purge all caches

### No students showing in the report
- Verify students are enrolled in the course
- Check that students have the `mod/hvp:saveresults` capability

### Scores showing as 0 or N/A
- This can happen if students haven't completed the H5P activity yet
- Some H5P content types may not report scores properly

## Support

For issues or questions, please check:
1. Moodle logs: Site administration → Reports → Logs
2. PHP error logs on your server
3. Browser console for JavaScript errors

## Version History
- **1.2-beta** (2025-01-12): Added group filtering
  - Group dropdown to filter students by group
  - Shows "All groups" or specific group members
  - Improved display formatting
- **1.1-beta** (2025-01-12): Bug fixes
  - Fixed CSS loading issue
  - Improved score display
- **1.0-beta** (2025-01-12): Beta release
  - Student results table view showing gradebook scores
  - Integration with HVP activity settings menu
  - Link to individual detailed results
  - Accurate attempt counting (parent records only)
  - Direct gradebook score display

## License
GPL v3 or later

## Credits
**Copyright 2025 Brian A. Pool**  
Created for Moodle 4.5.7 with HVP module  
Version: 1.2-beta
