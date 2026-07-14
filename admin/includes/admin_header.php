<?php
// admin/includes/admin_header.php
// This file mirrors the existing admin header for consistency.
require_once __DIR__ . '/../../includes/config.php'; // Ensure DB config is available if needed
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم | متجر أورا</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tailwind CSS -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body {font-family: 'Cairo', 'Outfit', sans-serif;}
        .admin-glass {background: rgba(15,23,42,0.6);backdrop-filter: blur(12px);-webkit-backdrop-filter: blur(12px);}
    </style>
</head>
<body class="h-full text-slate-100 flex overflow-hidden">
    <!-- Sidebar -->
    <?php include __DIR__ . '/sidebar.php'; ?>
    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Header -->
        <header class="h-20 bg-slate-900 border-b border-slate-800 flex items-center justify-between px-6 flex-shrink-0">
            <div class="flex items-center gap-4">
                <button id="admin-menu-btn" class="md:hidden p-2 rounded-lg bg-slate-800 text-slate-400 hover:text-white">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="text-xl font-bold text-white hidden sm:block">لوحة التحكم المتقدمة</h2>
            </div>
            <div class="flex items-center gap-4">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">الوضع النشط: مدير</span>
                <span class="text-xs text-slate-400" id="current-time"></span>
            </div>
        </header>
