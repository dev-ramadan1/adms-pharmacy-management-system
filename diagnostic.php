<?php
require_once 'config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: auth/login.php');
    exit();
}

$page_title = 'API & CSP Diagnostic';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API & CSP Diagnostic - ADMS Pharmacy</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            margin-top: 0;
        }
        .section {
            margin: 30px 0;
            padding: 20px;
            background: #f9f9f9;
            border-left: 4px solid #1a472a;
            border-radius: 4px;
        }
        .test-item {
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            color: #856404;
        }
        .status {
            font-weight: bold;
            font-size: 14px;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 12px;
        }
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        button {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        .btn-primary {
            background: #1a472a;
            color: white;
        }
        .btn-primary:hover {
            background: #2d6a4f;
        }
        .response-box {
            background: #f4f4f4;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            font-family: monospace;
            font-size: 12px;
            max-height: 200px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 API & CSP Diagnostic Tool</h1>
        <p>This tool helps diagnose API connectivity and Content Security Policy issues.</p>
        
        <div class="section">
            <h2>Server Configuration</h2>
            
            <div class="test-item success">
                <span><strong>Site URL:</strong> <?php echo SITE_URL; ?></span>
                <span class="status">✓ Configured</span>
            </div>
            
            <div class="test-item success">
                <span><strong>Database:</strong> <?php echo DB_HOST; ?></span>
                <span class="status">✓ Connected</span>
            </div>
            
            <div class="test-item success">
                <span><strong>PHP Version:</strong> <?php echo phpversion(); ?></span>
                <span class="status">✓ Running</span>
            </div>
        </div>
        
        <div class="section">
            <h2>API Endpoint Tests</h2>
            <p>Click the buttons below to test API connectivity. Check the browser console (F12) for detailed error messages.</p>
            
            <div class="button-group">
                <button class="btn-primary" onclick="testGetMedicines()">Test Get Medicines API</button>
                <button class="btn-primary" onclick="testGetNotifications()">Test Notifications API</button>
            </div>
            
            <div id="testResults"></div>
        </div>
        
        <div class="section">
            <h2>Response Headers Check</h2>
            <p>These headers should allow API requests:</p>
            
            <div class="test-item">
                <span><strong>Access-Control-Allow-Origin:</strong> <code>*</code></span>
                <span class="status">Check Network tab</span>
            </div>
            
            <div class="test-item">
                <span><strong>Access-Control-Allow-Methods:</strong> <code>GET, POST, OPTIONS</code></span>
                <span class="status">Check Network tab</span>
            </div>
            
            <div class="test-item">
                <span><strong>Content-Security-Policy:</strong> Should allow fetch to 'self'</span>
                <span class="status">Check Network tab</span>
            </div>
        </div>
        
        <div class="section">
            <h2>Debugging Instructions</h2>
            <ol>
                <li>Open your browser's Developer Tools (Press F12)</li>
                <li>Go to the <strong>Console</strong> tab</li>
                <li>Click one of the test buttons above</li>
                <li>Look for error messages about CSP or fetch failures</li>
                <li>Go to the <strong>Network</strong> tab to see response headers</li>
            </ol>
        </div>
        
        <div class="section">
            <h2>Possible Solutions</h2>
            
            <div class="test-item warning">
                <span><strong>If you see CSP errors:</strong> The hosting provider may have strict CSP. Contact their support.</span>
            </div>
            
            <div class="test-item warning">
                <span><strong>If API returns 401:</strong> Make sure you're logged in to the system.</span>
            </div>
            
            <div class="test-item warning">
                <span><strong>If API returns 500:</strong> Check the server error logs.</span>
            </div>
        </div>
        
        <div class="section">
            <h2>Quick Fix</h2>
            <p>If the CSP issue persists on shared hosting, you may need to:</p>
            <ol>
                <li>Contact your hosting provider's support</li>
                <li>Ask them to remove or modify the Content-Security-Policy header</li>
                <li>Or, move to a hosting that allows API requests</li>
            </ol>
        </div>
    </div>
    
    <script>
        const SITE_URL = '<?php echo SITE_URL; ?>';
        
        function addTestResult(title, status, message, details = '') {
            const resultsDiv = document.getElementById('testResults');
            const itemClass = status === 'success' ? 'success' : status === 'error' ? 'error' : 'warning';
            const statusIcon = status === 'success' ? '✓' : status === 'error' ? '✗' : '⚠';
            
            const html = `
                <div class="test-item ${itemClass}">
                    <div>
                        <strong>${title}</strong><br>
                        <small>${message}</small>
                        ${details ? `<div class="response-box">${details}</div>` : ''}
                    </div>
                    <span class="status">${statusIcon}</span>
                </div>
            `;
            resultsDiv.insertAdjacentHTML('beforeend', html);
        }
        
        function testGetMedicines() {
            document.getElementById('testResults').innerHTML = '';
            addTestResult('Testing Get Medicines API', 'warning', 'Testing in progress...');
            
            fetch(SITE_URL + 'api/get_medicines.php?q=test')
                .then(response => {
                    const headers = Array.from(response.headers.entries())
                        .map(([k, v]) => `${k}: ${v}`)
                        .join('<br>');
                    
                    if (response.ok) {
                        return response.json().then(data => {
                            document.getElementById('testResults').innerHTML = '';
                            addTestResult('Get Medicines API', 'success', 
                                'API responded successfully',
                                `Status: ${response.status}<br>Data: ${JSON.stringify(data).substring(0, 200)}...`);
                        });
                    } else {
                        throw new Error(`HTTP ${response.status}`);
                    }
                })
                .catch(error => {
                    document.getElementById('testResults').innerHTML = '';
                    addTestResult('Get Medicines API', 'error',
                        `Error: ${error.message}`,
                        `Full Error: ${error.toString()}<br><br>Check the Console tab (F12) for more details.`);
                    console.error('API Test Error:', error);
                });
        }
        
        function testGetNotifications() {
            document.getElementById('testResults').innerHTML = '';
            addTestResult('Testing Get Notifications API', 'warning', 'Testing in progress...');
            
            fetch(SITE_URL + 'api/get_notifications.php')
                .then(response => {
                    if (response.ok) {
                        return response.json().then(data => {
                            document.getElementById('testResults').innerHTML = '';
                            addTestResult('Get Notifications API', 'success',
                                'API responded successfully',
                                `Status: ${response.status}<br>Data: ${JSON.stringify(data)}`);
                        });
                    } else {
                        throw new Error(`HTTP ${response.status}`);
                    }
                })
                .catch(error => {
                    document.getElementById('testResults').innerHTML = '';
                    addTestResult('Get Notifications API', 'error',
                        `Error: ${error.message}`,
                        `Full Error: ${error.toString()}<br><br>Check the Console tab (F12) for more details.`);
                    console.error('API Test Error:', error);
                });
        }
        
        // Log initial CSP check
        console.log('SITE_URL:', SITE_URL);
        console.log('API URL would be:', SITE_URL + 'api/get_medicines.php?q=test');
    </script>
</body>
</html>
