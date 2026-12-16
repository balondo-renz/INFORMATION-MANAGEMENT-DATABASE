-- C2D TABLE CREATION

CREATE TABLE PERSON (
    Person_ID    NUMBER(10)  NOT NULL,
    Firstname    VARCHAR(50) NOT NULL,
    Middlename   VARCHAR(50),
    Lastname     VARCHAR(50) NOT NULL,
    Sex          VARCHAR(10) NOT NULL,
    Birthdate    DATE        NOT NULL,
    Person_Type  VARCHAR(10) NOT NULL,
    CONSTRAINT pk_person PRIMARY KEY (Person_ID),
    CONSTRAINT ck_person_sex CHECK (Sex IN ('Male','Female')),
    CONSTRAINT ck_person_type CHECK (Person_Type IN ('Student','Employee'))
);

CREATE TABLE PERSON_CONTACT_NUMBER (
    Person_ID      NUMBER(10)   NOT NULL,
    Contact_Number VARCHAR(20) NOT NULL,
    CONSTRAINT pk_person_contact PRIMARY KEY (Person_ID, Contact_Number),
    CONSTRAINT fk_pcontact_person FOREIGN KEY (Person_ID) REFERENCES PERSON (Person_ID)
);

CREATE TABLE GUARDIAN (
    Guardian_ID             NUMBER(10)  NOT NULL,
    Firstname               VARCHAR(50) NOT NULL,
    Middlename              VARCHAR(50),
    Lastname                VARCHAR(50) NOT NULL,
    Relationship_to_Student VARCHAR(50) NOT NULL,
    CONSTRAINT pk_guardian PRIMARY KEY (Guardian_ID)
);

CREATE TABLE GUARDIAN_CONTACT_NUMBER (
    Guardian_ID    NUMBER(10)  NOT NULL,
    Contact_Number VARCHAR(20) NOT NULL,
    CONSTRAINT pk_guardian_contact PRIMARY KEY (Guardian_ID, Contact_Number),
    CONSTRAINT fk_gcontact_guardian FOREIGN KEY (Guardian_ID) REFERENCES GUARDIAN (Guardian_ID)
);

CREATE TABLE STUDENT (
    Student_ID  NUMBER(10)  NOT NULL,
    Grade_Level VARCHAR(20) NOT NULL,
    Section     VARCHAR(50) NOT NULL,
    Guardian_ID NUMBER(10)  NOT NULL, -- Each student is overseen by exactly one guardian (one guardian can oversee many students)
    CONSTRAINT pk_student PRIMARY KEY (Student_ID),
    CONSTRAINT fk_student_person FOREIGN KEY (Student_ID) REFERENCES PERSON (Person_ID),
    CONSTRAINT fk_student_guardian FOREIGN KEY (Guardian_ID) REFERENCES GUARDIAN (Guardian_ID)
);

CREATE TABLE NUTRITIONAL_RECORD (
    Student_ID         NUMBER(10)  NOT NULL,
    Date_Measured      DATE        NOT NULL,
    Weight             NUMBER(5,2) NOT NULL, -- kg
    Height             NUMBER(4,2) NOT NULL, -- metres
    BMI                NUMBER(5,2),          -- derived: Weight / (Height * Height)
    HFA                VARCHAR(30),          -- Height-for-Age result
    Nutritional_Status VARCHAR(30),          -- BMI classification
    CONSTRAINT pk_nutritional_record PRIMARY KEY (Student_ID, Date_Measured), -- a student has at most one record per date
    CONSTRAINT fk_nutri_student FOREIGN KEY (Student_ID) REFERENCES STUDENT (Student_ID),
    CONSTRAINT ck_nutri_weight CHECK (Weight > 0),
    CONSTRAINT ck_nutri_height CHECK (Height > 0),
    CONSTRAINT ck_nutri_hfa CHECK (HFA IS NULL OR HFA IN ('Severely Stunted','Stunted','Normal','Tall')),
    CONSTRAINT ck_nutri_status CHECK (Nutritional_Status IS NULL OR Nutritional_Status IN ('Severely Wasted','Wasted','Normal','Overweight','Obese'))
);

CREATE TABLE EMPLOYEE (
    Employee_ID            NUMBER(10)   NOT NULL,
    Department             VARCHAR(100) NOT NULL,
    Position               VARCHAR(100) NOT NULL,
    IsMedical_Practitioner CHAR(1)      NOT NULL,
    CONSTRAINT pk_employee PRIMARY KEY (Employee_ID),
    CONSTRAINT fk_employee_person FOREIGN KEY (Employee_ID) REFERENCES PERSON (Person_ID),
    CONSTRAINT ck_employee_medprac CHECK (IsMedical_Practitioner IN ('Y','N'))
);

CREATE TABLE MEDICAL_PRACTITIONER (
    Employee_ID        NUMBER(10)  NOT NULL,
    PRC_License_Number VARCHAR(50) NOT NULL,
    Specialization     VARCHAR(100),
    Duty_Schedule      VARCHAR(100),
    CONSTRAINT pk_medprac PRIMARY KEY (Employee_ID),
    CONSTRAINT uq_medprac_prc UNIQUE (PRC_License_Number),
    CONSTRAINT fk_medprac_employee FOREIGN KEY (Employee_ID) REFERENCES EMPLOYEE (Employee_ID)
);

CREATE TABLE MEDICAL_HISTORY (
    MedicalHistory_ID NUMBER(10) NOT NULL,
    Person_ID         NUMBER(10) NOT NULL,
    CONSTRAINT pk_medhist PRIMARY KEY (MedicalHistory_ID),
    CONSTRAINT fk_medhist_person FOREIGN KEY (Person_ID) REFERENCES PERSON (Person_ID)
);

CREATE TABLE MH_ALLERGY (
    MedicalHistory_ID NUMBER(10)   NOT NULL,
    Allergy           VARCHAR(100) NOT NULL,
    CONSTRAINT pk_mh_allergy PRIMARY KEY (MedicalHistory_ID, Allergy),
    CONSTRAINT fk_mh_allergy FOREIGN KEY (MedicalHistory_ID) REFERENCES MEDICAL_HISTORY (MedicalHistory_ID)
);

CREATE TABLE MH_MEDICATION (
    MedicalHistory_ID NUMBER(10)   NOT NULL,
    Medication        VARCHAR(100) NOT NULL,
    CONSTRAINT pk_mh_medication PRIMARY KEY (MedicalHistory_ID, Medication),
    CONSTRAINT fk_mh_medication FOREIGN KEY (MedicalHistory_ID) REFERENCES MEDICAL_HISTORY (MedicalHistory_ID)
);

CREATE TABLE MH_PAST_MEDICAL_HISTORY (
    MedicalHistory_ID    NUMBER(10)    NOT NULL,
    Past_Medical_History VARCHAR(150) NOT NULL,
    CONSTRAINT pk_mh_past PRIMARY KEY (MedicalHistory_ID, Past_Medical_History),
    CONSTRAINT fk_mh_past FOREIGN KEY (MedicalHistory_ID) REFERENCES MEDICAL_HISTORY (MedicalHistory_ID)
);

CREATE TABLE GENERIC_MEDICINE (
    GenericMedicine_ID NUMBER(10)    NOT NULL,
    Generic_Name       VARCHAR(150) NOT NULL,
    CONSTRAINT pk_generic_medicine PRIMARY KEY (GenericMedicine_ID),
    CONSTRAINT uq_generic_name UNIQUE (Generic_Name)
);

CREATE TABLE MEDICINE (
    Medicine_ID        NUMBER(10)   NOT NULL,
    Medicine_Name      VARCHAR(150) NOT NULL,
    GenericMedicine_ID NUMBER(10)   NOT NULL,
    CONSTRAINT pk_medicine PRIMARY KEY (Medicine_ID),
    CONSTRAINT fk_medicine_generic FOREIGN KEY (GenericMedicine_ID) REFERENCES GENERIC_MEDICINE (GenericMedicine_ID)
);

CREATE TABLE BATCH (
    Batch_ID       NUMBER(10)   NOT NULL,
    Batch_Number   VARCHAR(50)  NOT NULL,
    Expiry_Date    DATE         NOT NULL,
    Batch_Price    NUMBER(10,2),
    Purchase_Date  DATE,
    Quantity_Received NUMBER(8) NOT NULL,
    Medicine_ID    NUMBER(10)   NOT NULL,
    CONSTRAINT pk_batch PRIMARY KEY (Batch_ID),
    CONSTRAINT uq_batch_number UNIQUE (Medicine_ID, Batch_Number),
    CONSTRAINT fk_batch_medicine FOREIGN KEY (Medicine_ID) REFERENCES MEDICINE (Medicine_ID),
    CONSTRAINT ck_batch_price CHECK (Batch_Price IS NULL OR Batch_Price >= 0),
    CONSTRAINT ck_batch_qty CHECK (Quantity_Received >= 0)
);

CREATE TABLE VISIT (
    Visit_ID            NUMBER(10)    NOT NULL,
    Person_ID           NUMBER(10)    NOT NULL,
    Visit_Date          DATE          NOT NULL,
    Visit_Time          VARCHAR(5)    NOT NULL,
    Concern             VARCHAR(500)  NOT NULL,
    Was_EarlyDismissed  CHAR(1)       NOT NULL,
    Is_Consultation     CHAR(1)       NOT NULL,
    Is_Medicine_Request CHAR(1)       NOT NULL,
    Is_First_Aid        CHAR(1)       NOT NULL,
    Is_Routine_Check    CHAR(1)       NOT NULL,
    CONSTRAINT pk_visit PRIMARY KEY (Visit_ID),
    CONSTRAINT fk_visit_person FOREIGN KEY (Person_ID) REFERENCES PERSON (Person_ID),
    CONSTRAINT ck_visit_early CHECK (Was_EarlyDismissed IN ('Y','N')),
    CONSTRAINT ck_visit_consult CHECK (Is_Consultation IN ('Y','N')),
    CONSTRAINT ck_visit_medreq CHECK (Is_Medicine_Request IN ('Y','N')),
    CONSTRAINT ck_visit_firstaid CHECK (Is_First_Aid IN ('Y','N')),
    CONSTRAINT ck_visit_routine CHECK (Is_Routine_Check IN ('Y','N')),
    CONSTRAINT ck_visit_type CHECK (
        Is_Consultation = 'Y' OR Is_Medicine_Request = 'Y' OR
        Is_First_Aid = 'Y' OR Is_Routine_Check = 'Y')
);

CREATE TABLE CONSULTATION (
    Visit_ID           NUMBER(10) NOT NULL,
    Practitioner_Notes VARCHAR(1000),
    Employee_ID        NUMBER(10) NOT NULL,
    CONSTRAINT pk_consultation PRIMARY KEY (Visit_ID),
    CONSTRAINT fk_consult_visit FOREIGN KEY (Visit_ID) REFERENCES VISIT (Visit_ID),
    CONSTRAINT fk_consult_practitioner FOREIGN KEY (Employee_ID) REFERENCES MEDICAL_PRACTITIONER (Employee_ID)
);

CREATE TABLE PRACTITIONER_DIAGNOSIS (
    Visit_ID  NUMBER(10)    NOT NULL,
    Diagnosis VARCHAR(200) NOT NULL,
    CONSTRAINT pk_prac_diag PRIMARY KEY (Visit_ID, Diagnosis),
    CONSTRAINT fk_prac_diag_consult FOREIGN KEY (Visit_ID) REFERENCES CONSULTATION (Visit_ID)
);

CREATE TABLE FIRST_AID (
    Visit_ID             NUMBER(10)   NOT NULL,
    Injury_Type          VARCHAR(100) NOT NULL,
    Incident_Description VARCHAR(500),
    Consciousness_Status VARCHAR(20)  NOT NULL,
    Student_ID           NUMBER(10),
    Employee_ID          NUMBER(10)   NOT NULL,
    CONSTRAINT pk_first_aid PRIMARY KEY (Visit_ID),
    CONSTRAINT fk_fa_visit FOREIGN KEY (Visit_ID) REFERENCES VISIT (Visit_ID),
    CONSTRAINT fk_fa_student FOREIGN KEY (Student_ID) REFERENCES STUDENT (Student_ID),
    CONSTRAINT fk_fa_practitioner FOREIGN KEY (Employee_ID) REFERENCES MEDICAL_PRACTITIONER (Employee_ID),
    CONSTRAINT ck_fa_conscious CHECK (Consciousness_Status IN ('Alert','Verbal','Pain','Unresponsive'))
);

CREATE TABLE MEDICINE_REQUEST (
    Visit_ID       NUMBER(10)   NOT NULL,
    Request_Status VARCHAR(25)  NOT NULL,
    CONSTRAINT pk_medicine_request PRIMARY KEY (Visit_ID),
    CONSTRAINT fk_medreq_visit FOREIGN KEY (Visit_ID) REFERENCES VISIT (Visit_ID),
    CONSTRAINT ck_medreq_status CHECK (Request_Status IN ('Pending','Fulfilled','Partially Fulfilled','Denied'))
);

CREATE TABLE MEDICINE_REQUEST_ITEM (
    RequestItem_ID     NUMBER(10) NOT NULL,
    Visit_ID           NUMBER(10) NOT NULL,
    Medicine_ID        NUMBER(10) NOT NULL,
    Quantity_Requested NUMBER(6)  NOT NULL,
    CONSTRAINT pk_medreq_item PRIMARY KEY (RequestItem_ID),
    CONSTRAINT fk_mritem_request FOREIGN KEY (Visit_ID) REFERENCES MEDICINE_REQUEST (Visit_ID),
    CONSTRAINT fk_mritem_medicine FOREIGN KEY (Medicine_ID) REFERENCES MEDICINE (Medicine_ID),
    CONSTRAINT ck_mritem_qty CHECK (Quantity_Requested > 0)
);

CREATE TABLE ROUTINE_CHECK (
    Visit_ID         NUMBER(10) NOT NULL,
    Systolic         NUMBER(3),
    Diastolic        NUMBER(3),
    Temperature      NUMBER(4,1),
    Pulse_Rate       NUMBER(3),
    Respiratory_Rate NUMBER(3),
    Remarks          VARCHAR(500),
    Employee_ID      NUMBER(10) NOT NULL,
    CONSTRAINT pk_routine_check PRIMARY KEY (Visit_ID),
    CONSTRAINT fk_rcheck_visit FOREIGN KEY (Visit_ID) REFERENCES VISIT (Visit_ID),
    CONSTRAINT fk_rcheck_employee FOREIGN KEY (Employee_ID) REFERENCES MEDICAL_PRACTITIONER (Employee_ID),
    CONSTRAINT ck_rcheck_bp CHECK (Systolic IS NULL OR Diastolic IS NULL OR Systolic > Diastolic),
    CONSTRAINT ck_rcheck_temp CHECK (Temperature IS NULL OR Temperature BETWEEN 30 AND 45)
);

CREATE TABLE TREATMENT_TYPE (
    TreatmentType_ID          NUMBER(10)   NOT NULL,
    TreatmentType_Name        VARCHAR(100) NOT NULL,
    TreatmentType_Description VARCHAR(300),
    CONSTRAINT pk_treatment_type PRIMARY KEY (TreatmentType_ID),
    CONSTRAINT uq_treatment_type_name UNIQUE (TreatmentType_Name)
);

CREATE TABLE TREATMENT (
    Treatment_ID          NUMBER(10)    NOT NULL,
    Visit_ID              NUMBER(10)    NOT NULL,
    TreatmentType_ID      NUMBER(10)    NOT NULL,
    Treatment_Description VARCHAR(500),
    Employee_ID           NUMBER(10)    NOT NULL,
    CONSTRAINT pk_treatment PRIMARY KEY (Treatment_ID),
    CONSTRAINT fk_treatment_visit FOREIGN KEY (Visit_ID) REFERENCES VISIT (Visit_ID),
    CONSTRAINT fk_treatment_type FOREIGN KEY (TreatmentType_ID) REFERENCES TREATMENT_TYPE (TreatmentType_ID),
    CONSTRAINT fk_treatment_employee FOREIGN KEY (Employee_ID) REFERENCES MEDICAL_PRACTITIONER (Employee_ID)
);

CREATE TABLE MEDICINE_DISPENSEMENT (
    MedicineDispensing_ID NUMBER(10) NOT NULL,
    RequestItem_ID        NUMBER(10) NOT NULL,
    Batch_ID              NUMBER(10) NOT NULL,
    Date_Issued           DATE       NOT NULL,
    Time_Issued           VARCHAR(5) NOT NULL,
    Quantity_Dispensed    NUMBER(6)  NOT NULL,
    Employee_ID           NUMBER(10) NOT NULL,
    CONSTRAINT pk_med_dispensement PRIMARY KEY (MedicineDispensing_ID),
    CONSTRAINT fk_disp_request_item FOREIGN KEY (RequestItem_ID) REFERENCES MEDICINE_REQUEST_ITEM (RequestItem_ID),
    CONSTRAINT fk_disp_batch FOREIGN KEY (Batch_ID) REFERENCES BATCH (Batch_ID),
    CONSTRAINT fk_disp_practitioner FOREIGN KEY (Employee_ID) REFERENCES MEDICAL_PRACTITIONER (Employee_ID),
    CONSTRAINT ck_disp_qty CHECK (Quantity_Dispensed > 0)
);
