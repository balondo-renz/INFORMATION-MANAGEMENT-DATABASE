-- Sequences used by the PHP module (run after C2D and C2E).
-- Start values sit just above the sample records in C2E, so new IDs never collide.
CREATE SEQUENCE seq_visit        START WITH 11 INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_request_item START WITH 4  INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_dispensing   START WITH 4  INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_treatment    START WITH 5  INCREMENT BY 1 NOCACHE;
