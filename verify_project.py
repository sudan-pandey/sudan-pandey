import os
from playwright.sync_api import sync_playwright

def run_verification():
    # Make directories for verification outputs
    os.makedirs("/home/jules/verification/videos", exist_ok=True)
    os.makedirs("/home/jules/verification/screenshots", exist_ok=True)

    with sync_playwright() as p:
        print("Launching Chromium browser...")
        browser = p.chromium.launch(headless=True)
        context = browser.new_context(
            record_video_dir="/home/jules/verification/videos",
            viewport={"width": 1280, "height": 800}
        )
        page = context.new_page()

        try:
            # CUJ 1: Visit Landing Page
            print("CUJ 1: Visiting Landing Page...")
            page.goto("http://localhost:8000/index.php")
            page.wait_for_timeout(1000)
            page.screenshot(path="/home/jules/verification/screenshots/landing_page.png")

            # CUJ 2: Visit Storefront 1 (Pokhara Handicrafts - Theme Classic)
            print("CUJ 2: Visiting Pokhara Handicrafts storefront...")
            page.goto("http://localhost:8000/store.php?business=1")
            page.wait_for_timeout(1000)
            page.screenshot(path="/home/jules/verification/screenshots/store_classic.png")

            # CUJ 3: Search for product
            print("CUJ 3: Searching for Ganesha...")
            page.locator("input[name='search']").fill("Ganesha")
            page.wait_for_timeout(500)
            # Use a more specific selector to hit the search button instead of Add to Cart
            page.locator("button:has-text('🔍 Search')").click()
            page.wait_for_timeout(1000)
            page.screenshot(path="/home/jules/verification/screenshots/store_search.png")

            # CUJ 4: Add to Cart
            print("CUJ 4: Adding to cart...")
            page.locator("button.btn-buy:has-text('Add to Cart')").first.click()
            page.wait_for_timeout(1000)

            # CUJ 5: View Cart and Update Qty
            print("CUJ 5: Viewing Cart and incrementing quantity...")
            page.goto("http://localhost:8000/cart.php")
            page.wait_for_timeout(1000)
            page.screenshot(path="/home/jules/verification/screenshots/cart_page.png")

            page.locator("input[name='quantity']").fill("2")
            page.wait_for_timeout(500)
            page.locator("button:has-text('💾')").click()
            page.wait_for_timeout(1000)
            page.screenshot(path="/home/jules/verification/screenshots/cart_updated.png")

            # CUJ 6: Checkout Process
            print("CUJ 6: Proceeding to checkout...")
            page.locator("a:has-text('Proceed to Checkout')").click()
            page.wait_for_timeout(1000)
            page.screenshot(path="/home/jules/verification/screenshots/checkout_page.png")

            # Fill in Checkout Form
            print("Filling delivery form details...")
            page.locator("#customer_name").fill("TU BCA Student")
            page.wait_for_timeout(300)
            page.locator("#customer_email").fill("student@bca.tu.edu.np")
            page.wait_for_timeout(300)
            page.locator("#customer_phone").fill("+9779841999999")
            page.wait_for_timeout(300)
            page.locator("#customer_address").fill("TU BCA Campus, Balkhu, Kathmandu, Nepal")
            page.wait_for_timeout(300)
            page.locator("#order_notes").fill("Academics Practical Demonstration Project Order.")
            page.wait_for_timeout(500)
            page.screenshot(path="/home/jules/verification/screenshots/checkout_filled.png")

            # Submit order
            print("Submitting checkout form...")
            page.locator("button:has-text('Place Cash on Delivery Order')").click()
            page.wait_for_timeout(1500)
            page.screenshot(path="/home/jules/verification/screenshots/order_confirmation.png")

            # CUJ 7: Let's also verify other storefront styles (Minimal)
            print("CUJ 7: Checking Storefront 2 (Himalayan Organic - Theme Minimal)...")
            page.goto("http://localhost:8000/store.php?business=2")
            page.wait_for_timeout(1000)
            page.screenshot(path="/home/jules/verification/screenshots/store_minimal.png")

            # CUJ 8: Checking Storefront 3 (Local Fashion House - Theme Modern)
            print("CUJ 8: Checking Storefront 3 (Local Fashion House - Theme Modern)...")
            page.goto("http://localhost:8000/store.php?business=3")
            page.wait_for_timeout(1000)
            page.screenshot(path="/home/jules/verification/screenshots/store_modern.png")

            # Hold final state for the video
            page.wait_for_timeout(1000)
            print("Verification CUJs run successfully!")

        except Exception as e:
            print(f"Error occurred during Playwright verification: {e}")
        finally:
            context.close()
            browser.close()

if __name__ == "__main__":
    run_verification()
