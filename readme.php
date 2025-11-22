For Regular Student Assistants (default dept):

    Whole Day → 08:00–17:00 (grace: 08:15 in, 16:45 out)
        ✅ON-TIME           //TODO: Morning Whole Day
        ✅LATE
        ✅UNDERTIME
        ✅LATE, UNDERTIME

    Half Day (Morning) → 08:00–12:00 (grace: 08:15 in, must out >= 12:00)
        ✅ON-TIME           //TODO: Morning Half Day
        ✅LATE
        ✅UNDERTIME
        ✅LATE, UNDERTIME

    Half Day (Afternoon) → 13:00–17:00 (grace: 13:00 in, out >= 16:45)
        ✅ON-TIME           //TODO: Afternoon Half Day
        ✅LATE
        ✅UNDERTIME
        ✅LATE, UNDERTIME




For Library Student Assistants (department = 'Library'): ✅ ❌ ⌛

    //* Whole Day Morning Shift → 08:00–17:00 (grace: 08:15:59 in, 16:45:00 out)
        ✅ON-TIME           //TODO: Library Morning Whole Day
        ✅LATE
        ✅UNDERTIME
        ✅LATE, UNDERTIME
        - if you time in 8:16 onwards -> considered as LATE (minus 1 hour)
        - if you time out before 16:45 or 4:45 PM like 16:44 or 04:44 PM it will tagged as "Undertime (Library Morning Whole Day, minus 1 hour)"

    //* Whole Day Afternoon Shift → 12:00–20:00 (grace: 12:15 in, 19:45 out)
        ✅ON-TIME           //TODO: Library Aternoon Whole Day
        ✅LATE
        ✅UNDERTIME
        ✅LATE, UNDERTIME
        - if you time in 12:16 onwards -> considered as LATE (minus 1 hour)
        - if you time out before 19:45 or 07:45 PM like 19:44 or 07:44 PM it will tagged as "Undertime (Library Afternoon Whole Day, minus 1 hour)" 

    //* Half Day 1st Shift → 08:00–12:00 (grace: 08:15 in, 12:00 strictly out until 12:59:59)
        ✅ON-TIME           //TODO: Library 1st Half
        ✅LATE              
        ✅UNDERTIME         
        ✅LATE, UNDERTIME   
        - if you time in 8:16 onwards -> considered as LATE (minus 1 hour)
        - if you out <= 12:00 PM like 11:59 AM it will be tagged as "Undertime (minus 1 hour)"

    //* Half Day 2nd Shift → 12:00–15:45 or 16:00
        ✅ON-TIME           //TODO: Library 2nd Half
        ✅LATE
        ✅UNDERTIME
        ✅LATE, UNDERTIME

    //* Half Day 3rd Shift → 16:00–20:00
        ✅ON-TIME             //TODO: Library 3rd Half
        ✅LATE
        ✅UNDERTIME
        ✅LATE, UNDERTIME


    KUNG LATE NA, LESS 1 HOUR
    KUNG LATE NA AT UNDERTIME PA, LESS 1 HOUR
    KUNG HINDI NAG BREAK I-NOTE NALANG


Other rules:

    If worked < 2 hours → Invalid / No Work

//? STUDENT ASSISTANT ACCOUNT
    - Can only view their own attendance logs and reports.
    - Cannot access admin functionalities like adding/editing/deleting users or generating reports for all users.
    - Can only edit their own profile information (e.g., password, contact details).
    - Cannot change their department or role.
    - Cannot view other students' attendance logs or reports.
    - Cannot access the admin dashboard or any admin-specific pages.
    - Limited access to certain features based on their role (e.g., cannot approve attendance corrections).

//TODO: Pakiayos ang MANAGE_USERS Module
//TODO: Pakiayos ang Student Dashboard and History
//TODO: Pakiayos ang PASSWORD update function