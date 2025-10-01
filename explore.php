<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: /auth.php'); exit; }
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore - CodeNest</title>
    <link rel="icon" href="/assets/logo.svg">
    <style>
        body { background: #f6f8fa; color: #24292f; font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif; }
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
        <h1>Explore</h1>
        <p style="margin-bottom:28px;">Discover trending repositories and users on CodeNest.</p>
        <h2 style="font-size:1.2rem;margin-bottom:16px;">Trending Repositories</h2>
        <div style="display:grid;gap:20px;">
            <div style="background:#f6f8fa;border:1px solid #d0d7de;border-radius:6px;padding:20px;">
                <div style="font-size:1.1rem;font-weight:600;color:#0969da;">openai/gpt-examples</div>
                <div style="color:#57606a;margin:6px 0 10px 0;">Sample GPT projects and demos for developers.</div>
                <div style="font-size:13px;color:#8250df;">Language: Python</div>
                <div style="font-size:13px;color:#57606a;">★ 2,340 &nbsp; | &nbsp; Forks: 180</div>
            </div>
            <div style="background:#f6f8fa;border:1px solid #d0d7de;border-radius:6px;padding:20px;">
                <div style="font-size:1.1rem;font-weight:600;color:#0969da;">vercel/nextjs-starter</div>
                <div style="color:#57606a;margin:6px 0 10px 0;">A modern Next.js starter template for web apps.</div>
                <div style="font-size:13px;color:#8250df;">Language: JavaScript</div>
                <div style="font-size:13px;color:#57606a;">★ 1,980 &nbsp; | &nbsp; Forks: 150</div>
            </div>
            <div style="background:#f6f8fa;border:1px solid #d0d7de;border-radius:6px;padding:20px;">
                <div style="font-size:1.1rem;font-weight:600;color:#0969da;">octocat/hello-world</div>
                <div style="color:#57606a;margin:6px 0 10px 0;">The classic "Hello World" example repository.</div>
                <div style="font-size:13px;color:#8250df;">Language: C++</div>
                <div style="font-size:13px;color:#57606a;">★ 1,200 &nbsp; | &nbsp; Forks: 90</div>
            </div>
        </div>
        <a href="dashboard.php" style="color:#0969da;text-decoration:underline;display:block;margin-top:32px;">&larr; Back to Dashboard</a>
    </div>
</body>
</html>