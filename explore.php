<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: /auth.php'); exit; }
include 'templates/header.php';
?>
<main class="container" style="max-width:900px;margin:40px auto;padding:20px;">
    <div style="background:#fff;border-radius:8px;box-shadow:0 2px 16px rgba(0,0,0,0.07);padding:32px;">
        <h1 style="font-size:2rem;margin-bottom:16px;color:#24292f;">Explore</h1>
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
</main>
<?php include 'templates/footer.php'; ?>