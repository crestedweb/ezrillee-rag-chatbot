<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Page Scraper</title>
    <style>
        #loader { display: none; }
    </style>
</head>
<body>
    <h1>Page Scraper</h1>

    <h3>Scrape a Page</h3>
    <input type="text" id="scrape-url" placeholder="Enter page URL">
    <button onclick="scrapePage()">Scrape</button>
    <span id="loader">Loading...</span>

    <script>
        const loader = document.getElementById('loader');

        async function scrapePage() {
            const url = document.getElementById('scrape-url').value.trim();
            if(!url) return alert('Please enter a URL');
            loader.style.display = 'inline';

            const response = await fetch('/scrape', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}' 
                },
                body: JSON.stringify({ url })
            });

            const data = await response.json();
            alert(data.message || data.error);
            loader.style.display = 'none';
        }
    </script>
</body>
</html>
