#!/usr/bin/env python3
import sys
import os

try:
    import pdfplumber
except ImportError:
    print("Installing pdfplumber...")
    os.system("pip install pdfplumber -q")
    import pdfplumber

pdf_path = r"c:\Users\colli\OneDrive\Documents\GitHub\halibizhomes\assets\documents\Halibiz Homes - Proposal.pdf"

try:
    with pdfplumber.open(pdf_path) as pdf:
        print(f"Total Pages: {len(pdf.pages)}\n")
        print("="*80)
        for i, page in enumerate(pdf.pages, 1):
            print(f"\n--- PAGE {i} ---\n")
            text = page.extract_text()
            if text:
                print(text)
            else:
                print("[No text content on this page]")
            print("\n" + "="*80)
except Exception as e:
    print(f"Error reading PDF: {e}")
    sys.exit(1)
