<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: /auth.php'); exit; }
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issues - CodeNest</title>
    <link rel="icon" href="/assets/logo.svg">
    <style>
        body { background: #f6f8fa; color: #24292f; font-family: -apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; }
        .container { max-width: 600px; margin: 60px auto; background: #fff; border-radius: 8px; box-shadow: 0 2px 16px rgba(0,0,0,0.07); padding: 40px 32px; }
        .logo { display: flex; align-items: center; font-size: 28px; font-weight: 700; color: #0969da; margin-bottom: 24px; }
        .logo img { margin-right: 10px; }
        h1 { font-size: 2rem; margin-bottom: 16px; }
        p { color: #57606a; }
    </style>
</head>
<body>
    <div class="container">
    <div class="logo"><img class="site-logo" src="/assets/logo.svg" alt="CodeNest logo" width="40" height="40" style="margin-right:8px;"><span>CodeNest</span></div>
        <h1>Issues</h1>
        <p style="margin-bottom:28px;">View and manage issues for your repositories.</p>
        <h2 style="font-size:1.2rem;margin-bottom:16px;">Your Issues</h2>
        <div style="display:grid;gap:20px;">
            <div style="background:#f6f8fa;border:1px solid #d0d7de;border-radius:6px;padding:20px;">
                <div style="font-size:1.05rem;font-weight:600;color:#d73a49;">[Open] Bug: Login fails on Safari</div>
                <div style="color:#57606a;margin:6px 0 10px 0;">Users are unable to log in using Safari browser. Error: Invalid CSRF token.</div>
                <div style="font-size:13px;color:#8250df;">Repository: openai/gpt-examples</div>
                <div style="font-size:13px;color:#57606a;">Created: 2025-09-10</div>
            </div>
            <div style="background:#f6f8fa;border:1px solid #d0d7de;border-radius:6px;padding:20px;">
                <div style="font-size:1.05rem;font-weight:600;color:#8250df;">[Closed] Feature: Add dark mode</div>
                <div style="color:#57606a;margin:6px 0 10px 0;">Request to add a dark mode toggle for the dashboard UI.</div>
                <div style="font-size:13px;color:#8250df;">Repository: vercel/nextjs-starter</div>
                <div style="font-size:13px;color:#57606a;">Created: 2025-08-28</div>
            </div>
            <div style="background:#f6f8fa;border:1px solid #d0d7de;border-radius:6px;padding:20px;">
                <div style="font-size:1.05rem;font-weight:600;color:#d73a49;">[Open] Enhancement: Improve repo search</div>
                <div style="color:#57606a;margin:6px 0 10px 0;">Search should support filtering by language and stars.</div>
                <div style="font-size:13px;color:#8250df;">Repository: octocat/hello-world</div>
                <div style="font-size:13px;color:#57606a;">Created: 2025-09-01</div>
            </div>
        </div>
        <a href="dashboard.php" style="color:#0969da;text-decoration:underline;display:block;margin-top:32px;">&larr; Back to Dashboard</a>
    </div>
</body>
</html>