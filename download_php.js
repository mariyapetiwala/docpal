const https = require('https');
const fs = require('fs');
const { exec } = require('child_process');
const path = require('path');

const url = "https://downloads.php.net/~windows/releases/php-8.3.30-nts-Win32-vs16-x64.zip";
const zipPath = path.join(__dirname, "php_full.zip");
const extractDir = path.join(__dirname, "php_bin");

function downloadFile(fileUrl, targetPath) {
    return new Promise((resolve, reject) => {
        console.log(`Getting: ${fileUrl}`);
        const request = https.get(fileUrl, (response) => {
            if (response.statusCode === 301 || response.statusCode === 302) {
                console.log(`Redirecting to ${response.headers.location}...`);
                resolve(downloadFile(response.headers.location, targetPath));
                return;
            }

            if (response.statusCode !== 200) {
                reject(new Error(`Failed to get '${fileUrl}' (${response.statusCode})`));
                return;
            }

            const file = fs.createWriteStream(targetPath);
            response.pipe(file);
            
            file.on('finish', () => {
                file.close();
                console.log("Download complete.");
                resolve();
            });

            file.on('error', (err) => {
                fs.unlink(targetPath, () => {});
                reject(err);
            });
        });

        request.on('error', (err) => {
            reject(err);
        });
    });
}

if (!fs.existsSync(extractDir)) {
    fs.mkdirSync(extractDir, { recursive: true });
}

// Clean up any old partial downloads
if (fs.existsSync(zipPath)) {
    fs.unlinkSync(zipPath);
}

downloadFile(url, zipPath)
    .then(() => {
        console.log("Extracting via PowerShell...");
        exec(`powershell -Command "Expand-Archive -Path '${zipPath}' -DestinationPath '${extractDir}' -Force"`, (err, stdout, stderr) => {
            if (err) {
                console.error("Extraction failed:", err);
            } else {
                console.log("PHP Extracted Successfully to php_bin!");
            }
        });
    })
    .catch(err => {
        console.error("Error:", err.message);
    });
