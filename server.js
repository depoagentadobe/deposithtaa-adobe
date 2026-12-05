const express = require('express');
const path = require('path');
const fs = require('fs');
const { v4: uuidv4 } = require('uuid');

const app = express();
const PORT = process.env.PORT || 3000;

// DYNAMIC PATHS - Fixes "/app/payload/master.hta not found" error
const PAYLOAD_DIR = path.join(__dirname, 'payload');
const MASTER_FILE = path.join(PAYLOAD_DIR, 'master.hta');

// Serve static HTML files (zoom-lure.html, zoom-success.html, etc.)
app.use(express.static(path.join(__dirname)));

// API Endpoint: Generate Unique Payload URL
app.get('/post.php', (req, res) => {
    if (req.query.route !== 'get-unique-payload') {
        return res.status(404).json({ error: 'Invalid route' });
    }

    // Verify master file exists dynamically
    if (!fs.existsSync(MASTER_FILE)) {
        console.error(`[ERROR] Master payload missing at: ${MASTER_FILE}`);
        return res.status(500).json({ 
            error: 'Master payload not found',
            debug_path: MASTER_FILE,
            cwd: __dirname 
        });
    }

    // Generate unique filename for Zoom context
    const uniqueId = uuidv4().split('-')[0];
    const timestamp = Date.now().toString(36);
    const uniqueFilename = `Zoom_Update_${uniqueId}_${timestamp}.hta`;
    
    // Copy master to unique file
    const uniquePath = path.join(PAYLOAD_DIR, uniqueFilename);
    try {
        fs.copyFileSync(MASTER_FILE, uniquePath);
        
        // Return JSON response expected by frontend
        return res.json({
            filename: uniqueFilename,
            url: `/payload/${uniqueFilename}`
        });
    } catch (err) {
        console.error('[ERROR] Failed to copy payload:', err);
        return res.status(500).json({ error: 'Payload generation failed' });
    }
});

// Serve payload files directly
app.use('/payload', express.static(PAYLOAD_DIR));

app.listen(PORT, () => {
    console.log(`[ZOOM LURE] Server running on port ${PORT}`);
    console.log(`[DEBUG] Payload dir: ${PAYLOAD_DIR}`);
    console.log(`[DEBUG] Master file exists: ${fs.existsSync(MASTER_FILE)}`);
});
