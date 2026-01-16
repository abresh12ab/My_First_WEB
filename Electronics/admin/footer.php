<?php
// footer.php
?>
        </main>
    </div>

    <!-- System Footer -->
    <footer class="admin-footer">
        <div class="footer-content">
            <p>&copy; <?php echo date('Y'); ?> Abyssinia Electronics. All rights reserved.</p>
            <div class="footer-links">
                <span>v1.0.0</span>
                <span>•</span>
                <a href="#">Privacy Policy</a>
                <span>•</span>
                <a href="#">Terms of Service</a>
            </div>
        </div>
    </footer>

    <style>
        .admin-footer {
            background: var(--dark);
            color: white;
            padding: 20px 0;
            margin-left: var(--sidebar-width);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-links {
            display: flex;
            align-items: center;
            gap: 15px;
            color: #cbd5e0;
        }

        .footer-links a {
            color: #cbd5e0;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: white;
        }

        @media (max-width: 1024px) {
            .admin-footer {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .footer-content {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            
            .footer-content {
                padding: 0 20px;
            }
        }
    </style>
</body>
</html>