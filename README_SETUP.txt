ResumeCraft - setup
1. Copy the ResumeCraft folder to xampp/htdocs (e.g. htdocs/Projects/ResumeCraft).
2. Start Apache + MySQL, run database_setup.sql once in phpMyAdmin (resumecraft DB) if not done already.
3. Login -> Dashboard -> Create New Resume. 8 steps: Personal, Summary, Education, Experience, Skills, Projects, Extras, Download.
4. All libraries (pdfmake, pdf.js, SweetAlert2) are bundled in js/vendor, so the builder works without internet.
Final PDF contains only the details entered in the form (no page numbers / ResumeCraft name).
