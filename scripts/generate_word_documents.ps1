$ErrorActionPreference = "Stop"

$Root = Split-Path -Parent $PSScriptRoot
$OutputDir = Join-Path $Root "project_documents"
$BuildRoot = Join-Path $OutputDir "_docx_build"

function Remove-SafeDirectory {
    param(
        [Parameter(Mandatory = $true)][string]$Path,
        [Parameter(Mandatory = $true)][string]$AllowedRoot
    )

    if (-not (Test-Path -LiteralPath $Path)) {
        return
    }

    $resolvedPath = (Resolve-Path -LiteralPath $Path).Path
    $resolvedRoot = (Resolve-Path -LiteralPath $AllowedRoot).Path

    if ($resolvedPath -eq $resolvedRoot -or -not $resolvedPath.StartsWith($resolvedRoot, [System.StringComparison]::OrdinalIgnoreCase)) {
        throw "Refusing to remove directory outside the generated documents folder: $resolvedPath"
    }

    Remove-Item -LiteralPath $resolvedPath -Recurse -Force
}

function Escape-Xml {
    param([AllowNull()][string]$Text)

    if ($null -eq $Text) {
        return ""
    }

    return [System.Security.SecurityElement]::Escape($Text)
}

function New-Parts {
    return ,([System.Collections.Generic.List[string]]::new())
}

function Add-Paragraph {
    param(
        [Parameter(Mandatory = $true)]$Parts,
        [AllowNull()][string]$Text,
        [string]$Style = "Normal",
        [switch]$Bold,
        [switch]$Italic
    )

    if ([string]::IsNullOrWhiteSpace($Text)) {
        $Parts.Add("<w:p/>")
        return
    }

    $styleXml = ""
    if ($Style -ne "Normal") {
        $styleXml = "<w:pPr><w:pStyle w:val=""$Style""/></w:pPr>"
    }

    $runPr = ""
    if ($Bold -or $Italic) {
        $runPr = "<w:rPr>"
        if ($Bold) { $runPr += "<w:b/>" }
        if ($Italic) { $runPr += "<w:i/>" }
        $runPr += "</w:rPr>"
    }

    $Parts.Add("<w:p>$styleXml<w:r>$runPr<w:t xml:space=""preserve"">$(Escape-Xml $Text)</w:t></w:r></w:p>")
}

function Add-Heading1 {
    param($Parts, [string]$Text)
    Add-Paragraph $Parts $Text "Heading1"
}

function Add-Heading2 {
    param($Parts, [string]$Text)
    Add-Paragraph $Parts $Text "Heading2"
}

function Add-Heading3 {
    param($Parts, [string]$Text)
    Add-Paragraph $Parts $Text "Heading3"
}

function Add-Bullet {
    param($Parts, [string]$Text)
    Add-Paragraph $Parts ("- " + $Text) "ListParagraph"
}

function Add-Numbered {
    param($Parts, [int]$Number, [string]$Text)
    Add-Paragraph $Parts ("$Number. " + $Text) "ListParagraph"
}

function Add-PageBreak {
    param($Parts)
    $Parts.Add("<w:p><w:r><w:br w:type=""page""/></w:r></w:p>")
}

function Add-Table {
    param(
        [Parameter(Mandatory = $true)]$Parts,
        [Parameter(Mandatory = $true)][object[]]$Rows
    )

    $xml = "<w:tbl><w:tblPr><w:tblW w:w=""0"" w:type=""auto""/><w:tblBorders><w:top w:val=""single"" w:sz=""6"" w:space=""0"" w:color=""D1D5DB""/><w:left w:val=""single"" w:sz=""6"" w:space=""0"" w:color=""D1D5DB""/><w:bottom w:val=""single"" w:sz=""6"" w:space=""0"" w:color=""D1D5DB""/><w:right w:val=""single"" w:sz=""6"" w:space=""0"" w:color=""D1D5DB""/><w:insideH w:val=""single"" w:sz=""6"" w:space=""0"" w:color=""D1D5DB""/><w:insideV w:val=""single"" w:sz=""6"" w:space=""0"" w:color=""D1D5DB""/></w:tblBorders></w:tblPr>"
    $rowIndex = 0

    foreach ($row in $Rows) {
        $xml += "<w:tr>"
        foreach ($cell in $row) {
            $shade = if ($rowIndex -eq 0) { "<w:shd w:fill=""E5E7EB""/>" } else { "" }
            $boldStart = if ($rowIndex -eq 0) { "<w:rPr><w:b/></w:rPr>" } else { "" }
            $xml += "<w:tc><w:tcPr><w:tcW w:w=""2400"" w:type=""dxa""/>$shade</w:tcPr><w:p><w:r>$boldStart<w:t xml:space=""preserve"">$(Escape-Xml ([string]$cell))</w:t></w:r></w:p></w:tc>"
        }
        $xml += "</w:tr>"
        $rowIndex++
    }

    $xml += "</w:tbl>"
    $Parts.Add($xml)
    Add-Paragraph $Parts ""
}

function Add-QA {
    param(
        [Parameter(Mandatory = $true)]$Parts,
        [int]$Number,
        [string]$Question,
        [string]$Answer
    )

    Add-Heading3 $Parts ("Q$Number. $Question")
    Add-Paragraph $Parts $Answer
}

function Write-Utf8File {
    param(
        [Parameter(Mandatory = $true)][string]$Path,
        [Parameter(Mandatory = $true)][string]$Content
    )

    $encoding = New-Object System.Text.UTF8Encoding $false
    [System.IO.File]::WriteAllText($Path, $Content, $encoding)
}

function Get-StylesXml {
    return @'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:docDefaults>
    <w:rPrDefault><w:rPr><w:rFonts w:ascii="Aptos" w:hAnsi="Aptos"/><w:sz w:val="22"/><w:color w:val="111827"/></w:rPr></w:rPrDefault>
    <w:pPrDefault><w:pPr><w:spacing w:after="160" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault>
  </w:docDefaults>
  <w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>
  <w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/><w:qFormat/><w:pPr><w:spacing w:after="220"/></w:pPr><w:rPr><w:b/><w:sz w:val="42"/><w:color w:val="0F172A"/></w:rPr></w:style>
  <w:style w:type="paragraph" w:styleId="Subtitle"><w:name w:val="Subtitle"/><w:basedOn w:val="Normal"/><w:qFormat/><w:pPr><w:spacing w:after="240"/></w:pPr><w:rPr><w:sz w:val="26"/><w:color w:val="475569"/></w:rPr></w:style>
  <w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:spacing w:before="340" w:after="160"/></w:pPr><w:rPr><w:b/><w:sz w:val="30"/><w:color w:val="1D4ED8"/></w:rPr></w:style>
  <w:style w:type="paragraph" w:styleId="Heading2"><w:name w:val="heading 2"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:spacing w:before="220" w:after="120"/></w:pPr><w:rPr><w:b/><w:sz w:val="25"/><w:color w:val="0F172A"/></w:rPr></w:style>
  <w:style w:type="paragraph" w:styleId="Heading3"><w:name w:val="heading 3"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:spacing w:before="160" w:after="80"/></w:pPr><w:rPr><w:b/><w:sz w:val="22"/><w:color w:val="111827"/></w:rPr></w:style>
  <w:style w:type="paragraph" w:styleId="ListParagraph"><w:name w:val="List Paragraph"/><w:basedOn w:val="Normal"/><w:qFormat/><w:pPr><w:ind w:left="360"/><w:spacing w:after="80"/></w:pPr></w:style>
</w:styles>
'@
}

function Save-Docx {
    param(
        [Parameter(Mandatory = $true)][string]$Path,
        [Parameter(Mandatory = $true)][string]$Title,
        [Parameter(Mandatory = $true)][string]$Subject,
        [Parameter(Mandatory = $true)]$Parts
    )

    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem

    $safeName = [System.IO.Path]::GetFileNameWithoutExtension($Path)
    $docBuild = Join-Path $BuildRoot $safeName
    Remove-SafeDirectory -Path $docBuild -AllowedRoot $BuildRoot

    New-Item -ItemType Directory -Path (Join-Path $docBuild "_rels") -Force | Out-Null
    New-Item -ItemType Directory -Path (Join-Path $docBuild "docProps") -Force | Out-Null
    New-Item -ItemType Directory -Path (Join-Path $docBuild "word\_rels") -Force | Out-Null

    $body = [string]::Join("`n", $Parts)
    $documentXml = @"
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:wpc="http://schemas.microsoft.com/office/word/2010/wordprocessingCanvas" xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:wp14="http://schemas.microsoft.com/office/word/2010/wordprocessingDrawing" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:w10="urn:schemas-microsoft-com:office:word" xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:w14="http://schemas.microsoft.com/office/word/2010/wordml" xmlns:wpg="http://schemas.microsoft.com/office/word/2010/wordprocessingGroup" xmlns:wpi="http://schemas.microsoft.com/office/word/2010/wordprocessingInk" xmlns:wne="http://schemas.microsoft.com/office/word/2006/wordml" xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape" mc:Ignorable="w14 wp14">
  <w:body>
$body
    <w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr>
  </w:body>
</w:document>
"@

    $created = [DateTime]::UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ")
    $contentTypes = @'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
  <Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>
  <Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>
</Types>
'@

    $rootRels = @'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>
</Relationships>
'@

    $documentRels = @'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>
'@

    $core = @"
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
  <dc:title>$(Escape-Xml $Title)</dc:title>
  <dc:subject>$(Escape-Xml $Subject)</dc:subject>
  <dc:creator>Codex</dc:creator>
  <cp:lastModifiedBy>Codex</cp:lastModifiedBy>
  <dcterms:created xsi:type="dcterms:W3CDTF">$created</dcterms:created>
  <dcterms:modified xsi:type="dcterms:W3CDTF">$created</dcterms:modified>
</cp:coreProperties>
"@

    $app = @'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">
  <Application>Codex OpenXML Generator</Application>
  <DocSecurity>0</DocSecurity>
  <ScaleCrop>false</ScaleCrop>
  <Company></Company>
  <LinksUpToDate>false</LinksUpToDate>
  <SharedDoc>false</SharedDoc>
  <HyperlinksChanged>false</HyperlinksChanged>
  <AppVersion>1.0</AppVersion>
</Properties>
'@

    Write-Utf8File (Join-Path $docBuild "[Content_Types].xml") $contentTypes
    Write-Utf8File (Join-Path $docBuild "_rels\.rels") $rootRels
    Write-Utf8File (Join-Path $docBuild "docProps\core.xml") $core
    Write-Utf8File (Join-Path $docBuild "docProps\app.xml") $app
    Write-Utf8File (Join-Path $docBuild "word\document.xml") $documentXml
    Write-Utf8File (Join-Path $docBuild "word\styles.xml") (Get-StylesXml)
    Write-Utf8File (Join-Path $docBuild "word\_rels\document.xml.rels") $documentRels

    if (Test-Path -LiteralPath $Path) {
        Remove-Item -LiteralPath $Path -Force
    }

    $zip = [System.IO.Compression.ZipFile]::Open($Path, [System.IO.Compression.ZipArchiveMode]::Create)
    try {
        Get-ChildItem -LiteralPath $docBuild -File -Recurse | ForEach-Object {
            $relative = $_.FullName.Substring($docBuild.Length).TrimStart(
                [System.IO.Path]::DirectorySeparatorChar,
                [System.IO.Path]::AltDirectorySeparatorChar
            )
            $entryName = $relative.Replace([System.IO.Path]::DirectorySeparatorChar, '/').Replace([System.IO.Path]::AltDirectorySeparatorChar, '/')
            [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $entryName, [System.IO.Compression.CompressionLevel]::Optimal) | Out-Null
        }
    } finally {
        $zip.Dispose()
    }
}

function Build-FinalReport {
    $p = New-Parts

    Add-Paragraph $p "Biometric Employee Attendance Management ERP System" "Title"
    Add-Paragraph $p "Final Project Report" "Subtitle"
    Add-Paragraph $p "Course / Module: CIT210 Enterprise Software Development"
    Add-Paragraph $p "Project Type: Laravel ERP Web Application with Flutter Mobile App"
    Add-Paragraph $p "Prepared Date: 30 June 2026"
    Add-Paragraph $p "Student Name: ______________________________"
    Add-Paragraph $p "Index / Registration No: ______________________________"
    Add-Paragraph $p "Institution: ______________________________"
    Add-PageBreak $p

    Add-Heading1 $p "Abstract"
    Add-Paragraph $p "This project is a Biometric Employee Attendance Management ERP System developed as a Laravel based web application with a connected Flutter mobile application. The system manages employees, user roles, attendance, biometric enrollment, leave requests, reports, and mobile QR based attendance capture. It supports Admin, HR Manager, and Employee users, and it uses Laravel Sanctum to secure the mobile API."
    Add-Paragraph $p "The important feature of the project is the combination of short-lived QR attendance sessions and mobile phone biometric verification. HR or Admin can generate an attendance QR from the ERP. The employee scans it using the mobile app, verifies fingerprint or Face ID on the phone, and then the Laravel API records check-in or check-out. The system stores attendance time, working minutes, status, method, device details, and audit logs."
    Add-Paragraph $p "For university demonstration, biometric templates are represented by controlled template codes in the ERP, while the Flutter app uses the phone biometric API through the local_auth package. No raw fingerprint image or face image is stored by the system. This keeps the project practical for demonstration while still showing the design of a secure biometric attendance workflow."

    Add-Heading1 $p "1. Introduction"
    Add-Paragraph $p "Attendance management is an important operational activity in any organization. Manual attendance registers and basic login based attendance systems are slow, difficult to audit, and vulnerable to proxy attendance. This project solves that problem by creating a digital ERP module where attendance is connected with employee records, biometric registration, QR verification, leave management, and reporting."
    Add-Paragraph $p "The project is divided into two applications. The Laravel web ERP is used by Admin and HR users for management tasks, while the Flutter mobile app is used by employees for biometric enrollment and attendance marking. Both applications communicate through a shared MySQL or MariaDB database and secure API endpoints."

    Add-Heading1 $p "2. Problem Statement"
    Add-Paragraph $p "Organizations need a reliable method to record employee attendance, calculate working hours, reduce duplicate records, prevent proxy attendance, and generate reports for HR decisions. A purely manual process can create errors in date, time, employee identity, leave status, and monthly working hour summaries. The proposed ERP system addresses these problems by using role based access, employee linked user accounts, biometric registration status, QR based attendance sessions, and automated report generation."

    Add-Heading1 $p "3. Project Objectives"
    Add-Bullet $p "Create a web based ERP module for employee attendance management."
    Add-Bullet $p "Provide secure login for Admin, HR Manager, and Employee roles."
    Add-Bullet $p "Allow Admin/HR to add, edit, view, and remove employee records."
    Add-Bullet $p "Register employee biometric status through a mobile enrollment QR workflow."
    Add-Bullet $p "Allow employees to mark attendance using mobile QR scan and phone biometric verification."
    Add-Bullet $p "Calculate working minutes and show working hours automatically after check-out."
    Add-Bullet $p "Prevent duplicate check-in/check-out and invalid attendance records."
    Add-Bullet $p "Provide leave request submission, approval, rejection, and overlap validation."
    Add-Bullet $p "Generate attendance reports, summary counts, and CSV export."
    Add-Bullet $p "Maintain biometric audit logs for enrollment and attendance actions."

    Add-Heading1 $p "4. Scope"
    Add-Heading2 $p "4.1 In Scope"
    Add-Bullet $p "Employee record management with departments, positions, contact details, status, and joined date."
    Add-Bullet $p "User account management linked to employees."
    Add-Bullet $p "Role based web access for Admin, HR Manager, and Employee."
    Add-Bullet $p "Mobile employee login using Laravel Sanctum token authentication."
    Add-Bullet $p "Mobile biometric enrollment using QR token validation and phone biometric confirmation."
    Add-Bullet $p "QR attendance check-in/check-out with one-time token and expiry validation."
    Add-Bullet $p "Attendance history, working hours, status, report filters, and CSV export."
    Add-Bullet $p "Leave request workflow with HR/Admin review."
    Add-Bullet $p "Automated feature and unit tests."
    Add-Heading2 $p "4.2 Out of Scope"
    Add-Bullet $p "Direct integration with a physical fingerprint scanner SDK."
    Add-Bullet $p "Payroll processing and salary calculation."
    Add-Bullet $p "Production grade device attestation, GPS geofence enforcement, and push notifications."
    Add-Bullet $p "Face image storage or raw fingerprint template storage."

    Add-Heading1 $p "5. Methodology"
    Add-Paragraph $p "The system follows an incremental development approach. Core employee and authentication modules are implemented first, followed by attendance, leave, reports, mobile API, biometric enrollment, QR attendance, and testing. The backend follows Laravel MVC patterns. The mobile app follows a service based Flutter structure with screens, models, and services."

    Add-Heading1 $p "6. Technology Stack"
    Add-Table $p @(
        @("Layer", "Technology", "Purpose")
        @("Backend", "PHP 8.3, Laravel 13.x", "Web ERP, MVC controllers, validation, routing, Eloquent ORM")
        @("API Security", "Laravel Sanctum 4.x", "Token based authentication for the Flutter mobile app")
        @("Database", "MySQL or MariaDB", "Persistent storage for employees, users, attendance, leave, devices, logs")
        @("Frontend Web", "Laravel Blade, CSS, Vite", "ERP pages for Admin, HR, and Employee users")
        @("Mobile", "Flutter, Dart SDK 3.11.x", "Cross-platform employee mobile app")
        @("Mobile Packages", "http, shared_preferences, mobile_scanner, local_auth, device_info_plus, intl", "API calls, session storage, QR scanning, biometric authentication, device metadata, date formatting")
        @("Testing", "PHPUnit / Laravel Test Runner, Flutter Test", "Automated backend feature tests and mobile unit/widget tests")
    )

    Add-Heading1 $p "7. System Architecture"
    Add-Paragraph $p "The system uses a client-server architecture. Web users access Laravel Blade pages through a browser. Mobile users access the Flutter app, which communicates with Laravel REST API endpoints. Laravel controllers validate requests, apply authorization rules, call Eloquent models, and update the MySQL/MariaDB database."
    Add-Paragraph $p "Web Browser -> Laravel Web Routes -> Controllers -> Eloquent Models -> MySQL/MariaDB"
    Add-Paragraph $p "Flutter Mobile App -> Laravel API Routes -> Sanctum Authentication -> API Controllers -> Eloquent Models -> MySQL/MariaDB"
    Add-Heading2 $p "7.1 MVC Usage"
    Add-Bullet $p "Models represent database entities such as Employee, User, Attendance, LeaveRequest, EmployeeDevice, QrAttendanceSession, BiometricEnrollmentSession, and BiometricLog."
    Add-Bullet $p "Views are Blade templates under resources/views for dashboard, employees, attendance, leave, reports, users, and login pages."
    Add-Bullet $p "Controllers handle business logic under app/Http/Controllers and app/Http/Controllers/Api."

    Add-Heading1 $p "8. Main Modules"
    Add-Heading2 $p "8.1 Authentication and Role Based Access"
    Add-Paragraph $p "The web login is handled by AuthController. It authenticates only active users linked to an employee profile. Routes are protected using auth middleware and a role middleware. Admin users can manage users, Admin/HR can manage employees and review leave, and employees can view their own attendance and submit leave requests."
    Add-Heading2 $p "8.2 Dashboard"
    Add-Paragraph $p "DashboardController calculates summary statistics such as employee count, user count for Admin, today's present count, pending leave count, monthly working hours, recent attendance records, and department summary."
    Add-Heading2 $p "8.3 Employee Management"
    Add-Paragraph $p "EmployeeController supports listing, searching, creating, viewing, editing, and deleting employees. When a new employee is created, biometric type and template code are prepared, biometric status is set to pending, and an optional linked user account can be created."
    Add-Heading2 $p "8.4 Biometric Enrollment"
    Add-Paragraph $p "BiometricEnrollmentController generates a unique enrollment token and QR payload for an employee whose biometric registration is pending or not registered. The QR is valid for 10 minutes. The mobile app scans it, validates the token, asks the employee to verify phone biometric authentication, and registers the device."
    Add-Heading2 $p "8.5 Mobile QR Attendance"
    Add-Paragraph $p "QrAttendanceController creates short-lived attendance QR sessions with active, used, and expired statuses. MobileAttendanceController validates the token, verifies the employee's active registered device, accepts biometric_verified=true only after the mobile app performs phone biometric authentication, and records check-in or check-out."
    Add-Heading2 $p "8.6 Leave Management"
    Add-Paragraph $p "LeaveController allows employees to submit leave requests and Admin/HR users to approve or reject them. The system rejects overlapping pending or approved leave requests for the same employee."
    Add-Heading2 $p "8.7 Reports"
    Add-Paragraph $p "ReportController provides attendance filters by employee, status, date range, total records, total hours, late count, half-day count, approved leave count, and CSV export."
    Add-Heading2 $p "8.8 Mobile Application"
    Add-Paragraph $p "The Flutter app has login, home, enrollment, attendance, QR scanner, history, local session storage, API client, QR parser, biometric service, and device metadata service. It supports Android emulator, physical phone, web, and desktop API base URLs."

    Add-Heading1 $p "9. Database Design"
    Add-Table $p @(
        @("Table", "Purpose", "Important Fields")
        @("users", "Stores ERP login accounts", "name, email, password, role, employee_id, status")
        @("employees", "Stores employee master data and biometric status", "employee_no, name, department, position, biometric_type, biometric_status, device_code")
        @("biometric_data", "Stores simulated biometric template information", "employee_id, biometric_type, biometric_template, device_code, registered_at")
        @("employee_devices", "Stores the authorized employee phone/device", "employee_id, user_id, device_id, device_name, platform, biometric_enabled, status")
        @("biometric_enrollment_sessions", "Stores enrollment QR token sessions", "employee_id, token, biometric_type, status, expires_at, used_at, created_by")
        @("qr_attendance_sessions", "Stores attendance QR token sessions", "token, attendance_type, expires_at, status, used_by, used_at, created_by")
        @("attendances", "Stores daily attendance records", "employee_id, attendance_date, check_in_time, check_out_time, working_minutes, status, method")
        @("biometric_logs", "Stores biometric enrollment and attendance audit logs", "employee_id, user_id, qr_session_id, enrollment_session_id, biometric_verified, device data, status")
        @("leave_requests", "Stores employee leave requests", "employee_id, leave_type, start_date, end_date, status, reviewed_by")
        @("personal_access_tokens", "Stores Sanctum API tokens", "tokenable, name, token, abilities, last_used_at")
    )
    Add-Heading2 $p "9.1 Key Relationships"
    Add-Bullet $p "A User belongs to one Employee through employee_id."
    Add-Bullet $p "An Employee has one BiometricData record."
    Add-Bullet $p "An Employee has many Attendances, LeaveRequests, EmployeeDevices, and BiometricEnrollmentSessions."
    Add-Bullet $p "An Attendance may belong to a QrAttendanceSession."
    Add-Bullet $p "A BiometricLog may link to an enrollment session, QR session, and attendance record."
    Add-Heading2 $p "9.2 Important Constraints"
    Add-Bullet $p "employees.employee_no is unique."
    Add-Bullet $p "biometric_data.employee_id is unique and biometric_template is unique."
    Add-Bullet $p "attendances has a unique pair of employee_id and attendance_date to prevent duplicate daily attendance records."
    Add-Bullet $p "employee_devices has a unique pair of employee_id and device_id to avoid duplicate device registration."
    Add-Bullet $p "QR and enrollment tokens are unique and expire after a short time."

    Add-Heading1 $p "10. Main Workflows"
    Add-Heading2 $p "10.1 Web Login Workflow"
    Add-Numbered $p 1 "User opens the login page."
    Add-Numbered $p 2 "Email and password are validated."
    Add-Numbered $p 3 "Laravel Auth attempts login only for active users linked to employees."
    Add-Numbered $p 4 "Session is regenerated and the user is redirected to the dashboard."
    Add-Heading2 $p "10.2 Employee Creation and Enrollment Workflow"
    Add-Numbered $p 1 "Admin or HR creates an employee."
    Add-Numbered $p 2 "System creates biometric data with pending status."
    Add-Numbered $p 3 "Admin or HR opens the biometric enrollment page."
    Add-Numbered $p 4 "A pending enrollment session and QR payload are generated."
    Add-Numbered $p 5 "Employee scans the QR using the mobile app and verifies phone biometric authentication."
    Add-Numbered $p 6 "The Laravel API registers the device, marks employee biometric status as registered, and writes an audit log."
    Add-Heading2 $p "10.3 QR Attendance Workflow"
    Add-Numbered $p 1 "Admin or HR opens Attendance > QR Attendance."
    Add-Numbered $p 2 "ERP creates a 60-second active QR attendance session."
    Add-Numbered $p 3 "Employee scans the QR using the mobile app."
    Add-Numbered $p 4 "The app validates the QR token through the API."
    Add-Numbered $p 5 "The app asks for fingerprint or Face ID using local_auth."
    Add-Numbered $p 6 "The app sends token, biometric_verified flag, and device metadata to the API."
    Add-Numbered $p 7 "The API verifies active employee user, active registered device, QR status, expiry, and duplicate attendance state."
    Add-Numbered $p 8 "Attendance is recorded as check-in or check-out and the QR session is marked used."
    Add-Heading2 $p "10.4 Leave Workflow"
    Add-Numbered $p 1 "Employee submits leave type, start date, end date, and reason."
    Add-Numbered $p 2 "System validates date range and overlapping pending/approved leave."
    Add-Numbered $p 3 "Leave is saved as pending."
    Add-Numbered $p 4 "Admin or HR approves or rejects the leave with a review note."

    Add-Heading1 $p "11. Attendance Logic"
    Add-Bullet $p "Check-in is rejected if the employee already has check-in for the selected date."
    Add-Bullet $p "Check-out is rejected if there is no check-in."
    Add-Bullet $p "Check-out time must be later than check-in time."
    Add-Bullet $p "Working minutes are calculated using the difference between check-in and check-out."
    Add-Bullet $p "If check-in is after 09:15, status is late."
    Add-Bullet $p "If total working time is less than 240 minutes, status becomes half_day unless the record is already late."
    Add-Bullet $p "The mobile auto mode marks check-in if no check-in exists, otherwise check-out if check-out is still empty."

    Add-Heading1 $p "12. Security and Validation"
    Add-Bullet $p "Passwords are hashed through Laravel's hashed cast and Hash facade."
    Add-Bullet $p "Web routes use auth and role middleware."
    Add-Bullet $p "Mobile routes use Sanctum auth:sanctum middleware."
    Add-Bullet $p "Mobile login is restricted to active employee role users only."
    Add-Bullet $p "Login API route is throttled."
    Add-Bullet $p "Attendance QR tokens are random, unique, short-lived, and one-time-use."
    Add-Bullet $p "Enrollment QR tokens are random, unique, expire after 10 minutes, and belong to one employee."
    Add-Bullet $p "Attendance marking verifies active registered device_id before accepting the request."
    Add-Bullet $p "Database transactions and lockForUpdate are used to avoid race conditions and duplicate attendance updates."
    Add-Bullet $p "BiometricLog records success and failed biometric actions with device, IP, user agent, and optional location."
    Add-Bullet $p "The system protects a shared MediCore database by refusing unlinked shared users from logging into this ERP module."

    Add-Heading1 $p "13. API Endpoints"
    Add-Table $p @(
        @("Method", "Endpoint", "Purpose")
        @("POST", "/api/mobile/login", "Employee mobile login and Sanctum token issue")
        @("GET", "/api/mobile/profile", "Load current employee profile")
        @("POST", "/api/mobile/logout", "Delete current mobile access token")
        @("POST", "/api/mobile/biometric/enrollment/validate", "Validate enrollment QR token")
        @("POST", "/api/mobile/biometric/register", "Register mobile biometric/device after phone biometric confirmation")
        @("GET", "/api/mobile/biometric/status", "Return employee biometric status and active device")
        @("POST", "/api/attendance/qr/validate", "Validate attendance QR token")
        @("POST", "/api/attendance/mark", "Record mobile QR biometric check-in/check-out")
        @("GET", "/api/attendance/history", "Return recent employee attendance history")
    )

    Add-Heading1 $p "14. Testing and Verification"
    Add-Paragraph $p "The project was verified using backend Laravel tests and Flutter tests on 30 June 2026."
    Add-Table $p @(
        @("Test Area", "Command", "Result")
        @("Laravel backend feature tests", "php artisan test", "18 tests passed, 122 assertions")
        @("Flutter mobile tests", "flutter test", "6 tests passed")
    )
    Add-Heading2 $p "14.1 Backend Test Coverage"
    Add-Bullet $p "Guest redirect to login."
    Add-Bullet $p "Active user login and inactive user rejection."
    Add-Bullet $p "Role permission enforcement."
    Add-Bullet $p "Shared database user protection."
    Add-Bullet $p "Employee creation with biometric and login account."
    Add-Bullet $p "Biometric reset."
    Add-Bullet $p "QR capture session generation."
    Add-Bullet $p "Attendance check-in/check-out validation and working time calculation."
    Add-Bullet $p "Rejecting checkout without check-in."
    Add-Bullet $p "Rejecting attendance when mobile biometric registration is incomplete."
    Add-Bullet $p "Overlapping leave request rejection."
    Add-Bullet $p "Seeder idempotency."
    Add-Bullet $p "Mobile biometric enrollment success and failure cases."
    Add-Bullet $p "Mobile QR attendance success, used QR rejection, false biometric rejection, expired QR rejection, and attendance history."
    Add-Heading2 $p "14.2 Flutter Test Coverage"
    Add-Bullet $p "API base URL normalization."
    Add-Bullet $p "QR parser plain token handling."
    Add-Bullet $p "Structured enrollment QR token extraction."
    Add-Bullet $p "Wrong QR type rejection."
    Add-Bullet $p "Fresh install login screen widget behavior."

    Add-Heading1 $p "15. Installation and Running Guide"
    Add-Heading2 $p "15.1 Laravel ERP"
    Add-Numbered $p 1 "Open terminal in biometric_employee_erp_laravel."
    Add-Numbered $p 2 "Run composer install."
    Add-Numbered $p 3 "Copy .env.example to .env."
    Add-Numbered $p 4 "Run php artisan key:generate."
    Add-Numbered $p 5 "Create database medicore_erp in MySQL/MariaDB."
    Add-Numbered $p 6 "Run php artisan migrate --seed."
    Add-Numbered $p 7 "Run npm install and npm run build."
    Add-Numbered $p 8 "Start server with php artisan serve --host=0.0.0.0 --port=8000."
    Add-Heading2 $p "15.2 Flutter Mobile App"
    Add-Numbered $p 1 "Open terminal in biometric_employee_erp_mobile."
    Add-Numbered $p 2 "Run flutter pub get."
    Add-Numbered $p 3 "Run flutter run."
    Add-Numbered $p 4 "Use http://10.0.2.2:8000/api for Android emulator."
    Add-Numbered $p 5 "Use http://127.0.0.1:8000/api for same computer, web, desktop, or iOS simulator."
    Add-Numbered $p 6 "Use http://YOUR_COMPUTER_LAN_IP:8000/api for a physical phone on the same WiFi."
    Add-Heading2 $p "15.3 Demo Login Details"
    Add-Table $p @(
        @("Role", "Email", "Password", "Biometric Code")
        @("Admin", "admin@erp.test", "admin123", "ADMIN-FP-1001")
        @("HR Manager", "hr@erp.test", "hr123456", "HR-FACE-1002")
        @("Employee", "employee@erp.test", "emp123456", "Generated after mobile enrollment")
    )

    Add-Heading1 $p "16. Limitations"
    Add-Bullet $p "The Laravel web side uses simulated biometric template codes for demonstration."
    Add-Bullet $p "The mobile app confirms phone biometric authentication, but the system does not store raw fingerprint or face templates."
    Add-Bullet $p "The app-level stable device ID is stored in shared preferences, so production systems should use stronger device attestation."
    Add-Bullet $p "Attendance QR depends on network connectivity and camera access."
    Add-Bullet $p "GPS latitude and longitude fields exist, but geofence enforcement is not fully implemented."
    Add-Bullet $p "Payroll, salary, shift roster, and notification modules are not part of this version."

    Add-Heading1 $p "17. Future Enhancements"
    Add-Bullet $p "Integrate an actual fingerprint scanner or face recognition vendor SDK."
    Add-Bullet $p "Add GPS geofence validation for office locations."
    Add-Bullet $p "Add push notifications for leave approvals and attendance reminders."
    Add-Bullet $p "Add shift schedules, payroll integration, and automatic absent marking."
    Add-Bullet $p "Add PDF report generation with charts."
    Add-Bullet $p "Add admin dashboard analytics and department level attendance trends."
    Add-Bullet $p "Add CI/CD pipeline, Docker deployment, and production environment hardening."
    Add-Bullet $p "Add stronger device attestation and remote device revoke notification."

    Add-Heading1 $p "18. Screenshot Checklist"
    Add-Paragraph $p "The following screenshots can be inserted before final submission if required by the institution:"
    Add-Bullet $p "Web login page."
    Add-Bullet $p "Admin dashboard."
    Add-Bullet $p "Employee list and employee profile."
    Add-Bullet $p "Biometric enrollment QR page."
    Add-Bullet $p "Attendance QR page."
    Add-Bullet $p "Attendance list and report page."
    Add-Bullet $p "Leave request page."
    Add-Bullet $p "Mobile login page."
    Add-Bullet $p "Mobile home/enrollment page."
    Add-Bullet $p "Mobile QR scanner and attendance result dialog."

    Add-Heading1 $p "19. Important Source Files"
    Add-Table $p @(
        @("Area", "Files")
        @("Web routes", "biometric_employee_erp_laravel/routes/web.php")
        @("API routes", "biometric_employee_erp_laravel/routes/api.php")
        @("Authentication", "app/Http/Controllers/AuthController.php, app/Http/Controllers/Api/MobileAuthController.php")
        @("Employees", "app/Http/Controllers/EmployeeController.php, app/Models/Employee.php")
        @("Attendance", "app/Http/Controllers/AttendanceController.php, app/Http/Controllers/QrAttendanceController.php, app/Http/Controllers/Api/MobileAttendanceController.php")
        @("Biometric enrollment", "app/Http/Controllers/BiometricEnrollmentController.php, app/Http/Controllers/Api/MobileBiometricController.php")
        @("Reports and leave", "app/Http/Controllers/ReportController.php, app/Http/Controllers/LeaveController.php")
        @("Mobile app", "lib/main.dart, lib/screens/home_screen.dart, lib/screens/login_screen.dart, lib/screens/qr_scanner_screen.dart")
        @("Mobile services", "lib/services/api_client.dart, biometric_auth_service.dart, device_metadata_service.dart, qr_parser.dart, session_store.dart")
        @("Tests", "tests/Feature/*.php, biometric_employee_erp_mobile/test/*.dart")
    )

    Add-Heading1 $p "20. Conclusion"
    Add-Paragraph $p "The Biometric Employee Attendance Management ERP System successfully demonstrates an integrated employee attendance workflow using Laravel, MySQL/MariaDB, and Flutter. The system improves the reliability of attendance records by linking attendance to employee accounts, biometric registration status, authorized mobile device metadata, one-time QR sessions, and audit logs. It also supports HR functions such as leave management, reports, and CSV export."
    Add-Paragraph $p "The completed project is suitable for final demonstration because the major workflows are implemented and verified by automated tests. The design is also extendable, allowing future integration with real biometric hardware, stronger mobile device security, payroll, and reporting enhancements."

    Add-Heading1 $p "References"
    Add-Bullet $p "Laravel Framework documentation."
    Add-Bullet $p "Laravel Sanctum documentation."
    Add-Bullet $p "Flutter framework documentation."
    Add-Bullet $p "mobile_scanner package documentation."
    Add-Bullet $p "local_auth package documentation."
    Add-Bullet $p "Project source code and automated test results from the analyzed workspace."

    return $p
}

function Build-VivaNotes {
    $p = New-Parts

    Add-Paragraph $p "Biometric Employee Attendance Management ERP System" "Title"
    Add-Paragraph $p "Full Viva Notes and Question Bank" "Subtitle"
    Add-Paragraph $p "Prepared Date: 30 June 2026"
    Add-Paragraph $p "Use this file for project explanation, demo preparation, and common viva questions."
    Add-PageBreak $p

    Add-Heading1 $p "1. Very Short Project Introduction"
    Add-Paragraph $p "My project is a Biometric Employee Attendance Management ERP System. It has a Laravel web ERP for Admin, HR, and Employee users, and a Flutter mobile app for employee biometric enrollment and QR based attendance. Admin or HR generates a QR code from the web ERP. The employee scans it from the mobile app, verifies fingerprint or Face ID on the phone, and the Laravel API records check-in or check-out securely."

    Add-Heading1 $p "2. One Minute Viva Explanation"
    Add-Paragraph $p "This system manages employee attendance in a secure and organized way. The web application is built with Laravel and MySQL/MariaDB. It includes login, role based access, employee management, biometric registration, QR attendance, leave management, reports, CSV export, and user management. The mobile app is built with Flutter. It connects to the Laravel API using Sanctum token authentication. First, an employee completes mobile biometric enrollment by scanning an enrollment QR. Then, for attendance, HR/Admin generates a short-lived QR code. The employee scans the QR, verifies phone biometric authentication, and the API records attendance only if the QR token is valid and the phone is the registered device. The system prevents duplicate attendance, calculates working hours, and keeps audit logs."

    Add-Heading1 $p "3. Two Minute Technical Explanation"
    Add-Paragraph $p "The backend follows Laravel MVC architecture. Routes are defined in web.php and api.php. Controllers handle validation, business rules, and database updates. Models represent database tables like Employee, User, Attendance, EmployeeDevice, QrAttendanceSession, BiometricEnrollmentSession, LeaveRequest, and BiometricLog. The mobile API is protected using Laravel Sanctum. Web access is protected using session authentication and role middleware."
    Add-Paragraph $p "For biometric enrollment, the web ERP creates a unique enrollment token and QR payload. The Flutter app scans it using mobile_scanner and verifies the employee using local_auth. Then the API stores the phone as an active EmployeeDevice and marks the employee biometric_status as registered. For attendance, the QR session is valid for 60 seconds and can be used only once. The API uses database transactions and lockForUpdate to prevent duplicate check-in/check-out. Working minutes are calculated during check-out. Reports summarize records, total hours, late count, half-day count, leave count, and CSV export."

    Add-Heading1 $p "4. Demo Order for Viva"
    Add-Numbered $p 1 "Start Laravel server using php artisan serve --host=0.0.0.0 --port=8000."
    Add-Numbered $p 2 "Open the ERP web app at http://127.0.0.1:8000."
    Add-Numbered $p 3 "Login as Admin using admin@erp.test / admin123."
    Add-Numbered $p 4 "Show dashboard statistics."
    Add-Numbered $p 5 "Show employees list and Demo Employee profile."
    Add-Numbered $p 6 "Open Demo Employee biometric enrollment page and show enrollment QR."
    Add-Numbered $p 7 "Open Flutter mobile app and login as employee@erp.test / emp123456."
    Add-Numbered $p 8 "Scan the enrollment QR and complete phone biometric verification."
    Add-Numbered $p 9 "In web ERP, open Attendance > QR Attendance and show generated QR."
    Add-Numbered $p 10 "In mobile app, scan attendance QR and verify fingerprint or Face ID."
    Add-Numbered $p 11 "Show attendance record in web attendance page and mobile history."
    Add-Numbered $p 12 "Show leave management and report export."

    Add-Heading1 $p "5. Code Map for Viva"
    Add-Table $p @(
        @("Topic", "Important File")
        @("Web routes", "routes/web.php")
        @("Mobile API routes", "routes/api.php")
        @("Web authentication", "app/Http/Controllers/AuthController.php")
        @("Mobile authentication", "app/Http/Controllers/Api/MobileAuthController.php")
        @("Employee CRUD", "app/Http/Controllers/EmployeeController.php")
        @("Biometric enrollment web", "app/Http/Controllers/BiometricEnrollmentController.php")
        @("Biometric enrollment API", "app/Http/Controllers/Api/MobileBiometricController.php")
        @("QR attendance web", "app/Http/Controllers/QrAttendanceController.php")
        @("Attendance logic", "app/Http/Controllers/AttendanceController.php and app/Http/Controllers/Api/MobileAttendanceController.php")
        @("Reports", "app/Http/Controllers/ReportController.php")
        @("Leave", "app/Http/Controllers/LeaveController.php")
        @("Mobile home workflow", "biometric_employee_erp_mobile/lib/screens/home_screen.dart")
        @("Mobile API client", "biometric_employee_erp_mobile/lib/services/api_client.dart")
        @("Phone biometric", "biometric_employee_erp_mobile/lib/services/biometric_auth_service.dart")
        @("QR parser", "biometric_employee_erp_mobile/lib/services/qr_parser.dart")
    )

    Add-Heading1 $p "6. Key Points to Memorize"
    Add-Bullet $p "Laravel web app handles ERP management; Flutter app handles employee mobile biometric and QR attendance."
    Add-Bullet $p "Admin, HR, and Employee are the three roles."
    Add-Bullet $p "Sanctum secures mobile API tokens."
    Add-Bullet $p "QR attendance tokens expire in 60 seconds and are one-time-use."
    Add-Bullet $p "Biometric enrollment tokens expire in 10 minutes."
    Add-Bullet $p "Attendance is accepted only from an active registered employee device."
    Add-Bullet $p "No raw fingerprint or face image is stored."
    Add-Bullet $p "Transactions and lockForUpdate prevent duplicate attendance changes."
    Add-Bullet $p "Working hours are calculated from check-in and check-out time difference."
    Add-Bullet $p "Backend tests passed: 18 tests, 122 assertions. Flutter tests passed: 6 tests."

    Add-Heading1 $p "7. Common Viva Questions and Answers"
    $q = 1
    Add-QA $p $q "What is your project?" "It is a Biometric Employee Attendance Management ERP System. It manages employees, roles, attendance, biometric enrollment, QR based attendance, leave requests, reports, and user accounts using Laravel and Flutter."; $q++
    Add-QA $p $q "Why did you select this project?" "Attendance is a common real-world HR problem. Manual systems can cause proxy attendance, duplicate records, late reporting, and calculation errors. This project solves those issues through digital attendance, QR verification, biometric confirmation, and automatic reports."; $q++
    Add-QA $p $q "Who are the users of the system?" "The users are Admin, HR Manager, and Employee. Admin manages users and full system data. HR manages employees, biometric enrollment, attendance, leave, and reports. Employees can view their own attendance, submit leave, and use the mobile app."; $q++
    Add-QA $p $q "What are the main modules?" "The main modules are authentication, dashboard, employee management, biometric enrollment, QR attendance, leave management, reports, user management, and Flutter mobile attendance."; $q++
    Add-QA $p $q "What is ERP?" "ERP means Enterprise Resource Planning. It is a system that manages important organizational operations in one place. In this project, the ERP focuses on HR attendance and employee management."; $q++
    Add-QA $p $q "Why did you use both web and mobile apps?" "The web app is suitable for Admin and HR management work. The mobile app is suitable for employees because biometric authentication and QR scanning are phone-based features."; $q++
    Add-QA $p $q "What is the backend technology?" "The backend is Laravel 13.x using PHP 8.3. It provides MVC structure, routing, validation, Eloquent ORM, Blade views, and API endpoints."; $q++
    Add-QA $p $q "What is the mobile technology?" "The mobile app is developed with Flutter and Dart. It uses packages such as http, shared_preferences, mobile_scanner, local_auth, device_info_plus, and intl."; $q++
    Add-QA $p $q "Which database is used?" "The project uses MySQL or MariaDB. The configured database name is medicore_erp."; $q++
    Add-QA $p $q "What is MVC?" "MVC means Model View Controller. Model handles data and database relationships, View handles user interface, and Controller handles request processing and business logic."; $q++
    Add-QA $p $q "How is MVC used in this project?" "Models are Employee, User, Attendance, LeaveRequest, EmployeeDevice, and other entities. Views are Laravel Blade pages. Controllers such as EmployeeController, AttendanceController, and ReportController handle logic."; $q++
    Add-QA $p $q "What is Laravel Sanctum?" "Laravel Sanctum is a package for API token authentication. In this project, the Flutter app logs in and receives a Sanctum token, then sends it in the Authorization header for protected mobile API requests."; $q++
    Add-QA $p $q "Why is Sanctum suitable here?" "It is lightweight, integrates well with Laravel, supports personal access tokens, and is suitable for first-party mobile app authentication."; $q++
    Add-QA $p $q "How does web authentication work?" "The web app uses Laravel session authentication. AuthController validates email and password, checks active status and employee link, regenerates the session, and redirects to dashboard."; $q++
    Add-QA $p $q "How does mobile authentication work?" "The mobile app sends email and password to /api/mobile/login. MobileAuthController verifies the employee user, creates a Sanctum token, and returns user, employee, biometric, and device information."; $q++
    Add-QA $p $q "How are passwords stored?" "Passwords are hashed. The User model uses Laravel's hashed cast, and some controller operations use Hash::make. Plain passwords are not stored."; $q++
    Add-QA $p $q "What is role based access control?" "Role based access control means each user can only access routes allowed for their role. For example, only Admin can manage users, while Admin and HR can manage employees."; $q++
    Add-QA $p $q "Where are routes defined?" "Web routes are in routes/web.php. Mobile API routes are in routes/api.php."; $q++
    Add-QA $p $q "What is the employee table used for?" "It stores employee master information such as employee number, name, department, position, email, phone, status, biometric type, biometric status, device code, and biometric registration date."; $q++
    Add-QA $p $q "What is biometric_data used for?" "It stores the demonstration biometric template information for each employee, including biometric type, template code, device code, and registered_at timestamp."; $q++
    Add-QA $p $q "Is the biometric system real?" "The mobile app uses real phone biometric authentication through local_auth. However, the Laravel side stores demo template codes instead of raw fingerprint or face templates. This is suitable for academic demonstration without special biometric hardware."; $q++
    Add-QA $p $q "Why do you not store raw fingerprint images?" "Storing raw biometric data is a high security and privacy risk. For this project, the phone verifies biometric identity locally, and the ERP stores only status, template code, and device metadata."; $q++
    Add-QA $p $q "How does biometric enrollment work?" "Admin/HR opens an employee enrollment page. Laravel creates an enrollment session token and QR payload. The employee scans it in the mobile app, confirms phone biometric authentication, and the API registers the device."; $q++
    Add-QA $p $q "How long is enrollment QR valid?" "The enrollment QR session is valid for 10 minutes. If it expires, the system marks it expired and a new QR must be generated."; $q++
    Add-QA $p $q "What happens after successful enrollment?" "The employee biometric_status becomes registered, biometric_registered_at is saved, biometric_data registered_at is updated, the mobile device becomes active, and a biometric log is created."; $q++
    Add-QA $p $q "How can HR reset biometric registration?" "HR/Admin can use the biometric reset function. It removes active device authorization, cancels pending sessions, clears employee biometric status, and records a log."; $q++
    Add-QA $p $q "What is employee_devices table?" "It stores the authorized device for an employee, including device_id, device_name, platform, biometric_type, biometric_enabled, status, registered_at, and last_used_at."; $q++
    Add-QA $p $q "Why do you store device metadata?" "Device metadata helps the API accept attendance only from the registered employee device, reducing proxy attendance from another phone."; $q++
    Add-QA $p $q "How does QR attendance work?" "HR/Admin creates a QR attendance session. The employee scans the QR, validates it through API, verifies phone biometric authentication, and the API records check-in or check-out."; $q++
    Add-QA $p $q "How long is attendance QR valid?" "Attendance QR is valid for 60 seconds. This short expiry reduces misuse and stale QR scanning."; $q++
    Add-QA $p $q "Can one QR be used multiple times?" "No. After successful attendance, the QR session status becomes used and used_at/used_by are saved. Reuse is rejected."; $q++
    Add-QA $p $q "How do you prevent duplicate attendance?" "The attendances table has a unique employee_id and attendance_date pair. The code also uses validation and database row locking to reject duplicate check-in and check-out."; $q++
    Add-QA $p $q "What is lockForUpdate?" "lockForUpdate locks the selected database row inside a transaction so two requests cannot update the same attendance row at the same time."; $q++
    Add-QA $p $q "Why are transactions used?" "Transactions make related database changes succeed or fail together. For example, attendance record, QR session status, device last_used_at, and biometric log should remain consistent."; $q++
    Add-QA $p $q "How is check-in/check-out decided?" "If the QR session has a fixed type, that type is used. If it is auto, the system checks today's attendance: no check-in means check-in, check-in without check-out means check-out."; $q++
    Add-QA $p $q "How are working hours calculated?" "During check-out, the system calculates the difference in minutes between check_in_time and check_out_time. The model converts working_minutes to a formatted hours/minutes string."; $q++
    Add-QA $p $q "How is late attendance detected?" "If check-in time is after 09:15, the status is set to late."; $q++
    Add-QA $p $q "How is half-day detected?" "If total working minutes are below 240 minutes after check-out, the status becomes half_day unless it is already late."; $q++
    Add-QA $p $q "What happens if checkout is attempted before check-in?" "The system rejects it and does not create an empty attendance record."; $q++
    Add-QA $p $q "What happens if QR expires?" "The API marks the QR as expired and returns an error. The user must scan a new QR."; $q++
    Add-QA $p $q "What happens if phone biometric verification fails?" "The attendance or enrollment request is rejected. A failed biometric log can be written for audit."; $q++
    Add-QA $p $q "What is BiometricLog?" "It is an audit table for biometric actions. It stores employee, user, QR or enrollment session, attendance, biometric_verified flag, device data, IP, user agent, optional location, status, and message."; $q++
    Add-QA $p $q "How does leave management work?" "Employee submits leave request. The system validates date range and overlapping leave. Admin or HR reviews and approves or rejects it with optional note."; $q++
    Add-QA $p $q "How do you prevent overlapping leave?" "The system checks existing pending or approved leave for the same employee where date ranges overlap. If overlap exists, it returns a validation error."; $q++
    Add-QA $p $q "What reports are available?" "Attendance reports can filter by employee, status, from date, and to date. The report shows records count, total hours, late count, half-day count, approved leave count, and CSV export."; $q++
    Add-QA $p $q "How does CSV export work?" "ReportController streams a CSV response with employee number, employee name, date, check-in, check-out, working hours, status, method, and device."; $q++
    Add-QA $p $q "What is the dashboard showing?" "It shows employee count, user count for Admin, today's present count, pending leaves, monthly hours, recent attendance, and department summary."; $q++
    Add-QA $p $q "What Flutter screen handles the main mobile workflow?" "home_screen.dart handles dashboard, enrollment scanning, attendance scanning, history loading, biometric authentication calls, and dialogs."; $q++
    Add-QA $p $q "What does api_client.dart do?" "It normalizes the API base URL, sends HTTP GET/POST requests, attaches Bearer token headers, parses JSON responses, and throws ApiException for errors."; $q++
    Add-QA $p $q "What does qr_parser.dart do?" "It accepts either a plain QR token or a JSON payload with type and token. It can reject a structured QR if the expected type is different."; $q++
    Add-QA $p $q "What does biometric_auth_service.dart do?" "It checks whether the phone supports biometrics, whether biometrics are enrolled, and then requests biometric-only authentication using local_auth."; $q++
    Add-QA $p $q "What does device_metadata_service.dart do?" "It creates or loads a stable app-level device ID and collects platform/device name information using device_info_plus."; $q++
    Add-QA $p $q "Where is the mobile session stored?" "The mobile app stores token, API base URL, employee data, biometric status, and device data in shared_preferences through SessionStore."; $q++
    Add-QA $p $q "How does the app choose API URL?" "The default is 10.0.2.2 for Android emulator and 127.0.0.1 for web/desktop/iOS simulator. The login screen also lets the user edit the API URL."; $q++
    Add-QA $p $q "Why must physical phone use LAN IP?" "On a physical phone, 127.0.0.1 points to the phone itself, not the computer. Therefore the phone must use the computer's LAN IP and Laravel must run with --host=0.0.0.0."; $q++
    Add-QA $p $q "What are the most important database tables?" "employees, users, attendances, biometric_data, employee_devices, biometric_enrollment_sessions, qr_attendance_sessions, biometric_logs, leave_requests, and personal_access_tokens."; $q++
    Add-QA $p $q "What are the important relationships?" "User belongs to Employee. Employee has attendance records, leave requests, device records, biometric data, and enrollment sessions. Attendance can belong to a QR session."; $q++
    Add-QA $p $q "What primary/unique constraints are important?" "employee_no is unique, biometric_template is unique, one attendance per employee per date is unique, QR tokens are unique, enrollment tokens are unique, and employee device pairs are unique."; $q++
    Add-QA $p $q "What validation is used in attendance?" "The system validates action, date, time, biometric template or device, no future attendance, check-in before check-out, duplicate prevention, QR expiry, and device authorization."; $q++
    Add-QA $p $q "How is inactive user handled?" "Inactive users cannot login. Mobile API also rejects inactive users and inactive employee profiles."; $q++
    Add-QA $p $q "How is the shared database protected?" "The web login requires users to be linked to an employee_id. Tests also verify that unlinked shared MediCore users cannot login or be managed by this ERP module."; $q++
    Add-QA $p $q "What test results did you get?" "Backend Laravel tests passed with 18 tests and 122 assertions. Flutter tests passed with 6 tests."; $q++
    Add-QA $p $q "What backend features are tested?" "Login, roles, employee creation, biometric reset, QR session creation, attendance validation, checkout validation, pending biometric rejection, leave overlap, seeder idempotency, mobile enrollment, mobile QR attendance, expired QR, used QR, and mobile history."; $q++
    Add-QA $p $q "What Flutter features are tested?" "API URL normalization, QR token parsing, structured enrollment QR parsing, wrong QR type rejection, and fresh install login screen rendering."; $q++
    Add-QA $p $q "What is the main security advantage of the system?" "Attendance requires three checks: valid employee account, authorized registered device, and successful phone biometric authentication with a one-time short-lived QR token."; $q++
    Add-QA $p $q "What happens if an employee loses the phone?" "HR/Admin can reset biometric registration. The old device becomes removed, and the employee must enroll again with a new device."; $q++
    Add-QA $p $q "Can Admin/HR mark attendance manually?" "The web attendance record flow supports biometric template based attendance, but it still requires the employee biometric registration and active device status to be completed."; $q++
    Add-QA $p $q "What is the difference between enrollment QR and attendance QR?" "Enrollment QR connects the employee's phone biometric/device to the ERP and is valid for 10 minutes. Attendance QR records check-in/check-out and is valid for 60 seconds."; $q++
    Add-QA $p $q "What is biometric_template_code?" "It is a demo template identifier such as EMP-FP-id or EMP-FACE-id. It represents biometric registration in the academic demo instead of storing actual biometric raw data."; $q++
    Add-QA $p $q "Why is audit logging useful?" "Audit logs help trace successful and failed biometric actions, device information, IP address, user agent, and related attendance or QR session. This helps accountability and debugging."; $q++
    Add-QA $p $q "What are the limitations?" "The project does not integrate a real fingerprint scanner SDK, does not store actual biometric templates, does not include payroll, and does not enforce GPS geofence in this version."; $q++
    Add-QA $p $q "What future improvements can be added?" "Real biometric hardware SDK integration, stronger device attestation, GPS geofence, push notifications, payroll, shift management, PDF reports, analytics dashboard, and CI/CD deployment."; $q++
    Add-QA $p $q "What was a main challenge?" "A main challenge is connecting web-generated QR sessions with a mobile biometric workflow while preventing duplicate attendance and reused QR tokens. This was handled with unique tokens, expiry, transactions, and device checks."; $q++
    Add-QA $p $q "What did you learn from the project?" "I learned Laravel MVC, Eloquent relationships, validation, Sanctum API authentication, Flutter API integration, QR scanning, local biometric authentication, database transactions, and feature testing."; $q++
    Add-QA $p $q "How can the system scale in future?" "The system can be extended with shift tables, payroll tables, notification services, caching, queue jobs, separate API server deployment, and stronger production security."; $q++
    Add-QA $p $q "What is your final conclusion?" "The project successfully demonstrates a complete attendance ERP workflow with employee management, secure role access, mobile biometric enrollment, QR attendance, leave, reports, audit logs, and automated tests."; $q++

    Add-Heading1 $p "8. Viva Fast Revision Table"
    Add-Table $p @(
        @("Topic", "One-Line Answer")
        @("Framework", "Laravel 13.x backend and Flutter mobile app")
        @("Database", "MySQL/MariaDB database named medicore_erp")
        @("Authentication", "Web sessions for ERP and Sanctum tokens for mobile API")
        @("Roles", "Admin, HR Manager, Employee")
        @("QR expiry", "Attendance QR: 60 seconds; Enrollment QR: 10 minutes")
        @("Biometric", "Phone biometric through local_auth plus ERP demo template status")
        @("Duplicate prevention", "Unique employee/date attendance row, validation, transactions, lockForUpdate")
        @("Reports", "Filter attendance, summary counts, total hours, CSV export")
        @("Tests", "Backend 18 passed/122 assertions; Flutter 6 passed")
    )

    Add-Heading1 $p "9. If Examiner Asks About Real Biometric Hardware"
    Add-Paragraph $p "Answer: This academic version demonstrates the biometric workflow using phone biometric authentication and simulated ERP template codes. For a production hardware fingerprint scanner, I would integrate the vendor SDK or device API, store only secure template references, and keep raw biometric data protected according to privacy rules."

    Add-Heading1 $p "10. If Examiner Asks for the Strongest Feature"
    Add-Paragraph $p "Answer: The strongest feature is the combined QR plus mobile biometric attendance flow. It requires a valid employee login, active registered device, phone biometric confirmation, a valid one-time QR token, and database validation. This is stronger than a normal attendance form."

    Add-Heading1 $p "11. If Examiner Asks for Weakness"
    Add-Paragraph $p "Answer: The main limitation is that the project does not connect to a dedicated physical biometric scanner. The phone biometric workflow is good for demonstration, but production use should add hardware SDK integration and stronger device attestation."

    Add-Heading1 $p "12. Closing Statement"
    Add-Paragraph $p "This project is complete as an academic ERP demonstration because it covers full attendance lifecycle: employee creation, biometric enrollment, secure attendance marking, check-in/check-out validation, leave management, reporting, user roles, mobile app integration, and automated testing."

    return $p
}

New-Item -ItemType Directory -Path $OutputDir -Force | Out-Null
if (Test-Path -LiteralPath $BuildRoot) {
    Remove-SafeDirectory -Path $BuildRoot -AllowedRoot $OutputDir
}
New-Item -ItemType Directory -Path $BuildRoot -Force | Out-Null

$reportPath = Join-Path $OutputDir "Biometric_Employee_ERP_Final_Report.docx"
$vivaPath = Join-Path $OutputDir "Biometric_Employee_ERP_Viva_Notes.docx"

Save-Docx -Path $reportPath -Title "Biometric Employee Attendance Management ERP System - Final Report" -Subject "Final project report" -Parts (Build-FinalReport)
Save-Docx -Path $vivaPath -Title "Biometric Employee Attendance Management ERP System - Viva Notes" -Subject "Viva notes and question bank" -Parts (Build-VivaNotes)

Remove-SafeDirectory -Path $BuildRoot -AllowedRoot $OutputDir

Write-Host "Generated:"
Write-Host $reportPath
Write-Host $vivaPath
