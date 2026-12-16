-- Extra sequences for the Student Health Profile module (run once, after C2D/C2E/C2F).
-- Start values sit just above the sample records in C2E.
CREATE SEQUENCE seq_person          START WITH 11 INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_guardian        START WITH 7  INCREMENT BY 1 NOCACHE;
CREATE SEQUENCE seq_medical_history START WITH 5  INCREMENT BY 1 NOCACHE;
