# @generated Oikaze — Apache clean URLs (DocumentRoot = public/)

<IfModule mod_rewrite.c>
    RewriteEngine On
    # 実在ファイル/ディレクトリはそのまま配信(静的アセット)
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]
    # クリーン URL: 残りはすべてフロントコントローラへ
    RewriteRule ^ index.php [L]
</IfModule>
