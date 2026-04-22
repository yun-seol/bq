<?php
// Simple script to test Google Cloud TTS API Key
// Usage: browser access /admin/api/test_key.php?key=YOUR_KEY

header('Content-Type: text/html; charset=utf-8');

$apiKey = $_GET['key'] ?? '';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Google TTS API Key Tester</title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        pre { background: #f4f4f4; padding: 10px; border: 1px solid #ccc; }
    </style>
</head>
<body>
    <h2>Google Cloud TTS API Key Tester</h2>
    <form method="get">
        <label>API Key: <input type="text" name="key" value="<?php echo htmlspecialchars($apiKey); ?>" style="width: 300px;"></label>
        <button type="submit">Test Key</button>
    </form>
    <hr>
    
<?php
if ($apiKey) {
    echo "<h3>Testing Key...</h3>";
    
    $url = "https://texttospeech.googleapis.com/v1/text:synthesize?key={$apiKey}";
    $payload = [
        'input' => ['text' => 'Hello, this is a test.'],
        'voice' => ['languageCode' => 'en-US', 'name' => 'en-US-Neural2-A'],
        'audioConfig' => ['audioEncoding' => 'MP3']
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);
    
    echo "<p>HTTP Code: <strong>$httpCode</strong></p>";
    
    if ($httpCode == 200) {
        $result = json_decode($response, true);
        if (isset($result['audioContent'])) {
            echo "<p class='success'>Success! The API key is valid and TTS service is enabled.</p>";
            echo "<audio controls src='data:audio/mp3;base64," . $result['audioContent'] . "'></audio>";
        } else {
             echo "<p class='error'>Failed: Check response.</p>";
             echo "<pre>" . htmlspecialchars(print_r($result, true)) . "</pre>";
        }
    } else {
        echo "<p class='error'>Error: API Request Failed.</p>";
        $data = json_decode($response, true);
        echo "<pre>" . htmlspecialchars(print_r($data, true)) . "</pre>";
        
        if ($httpCode == 403) {
            echo "<p><strong>Tip:</strong> 403 usually means the 'Cloud Text-to-Speech API' is not enabled for this project, or the key has restrictions.</p>";
        }
    }
}
?>
</body>
</html>
