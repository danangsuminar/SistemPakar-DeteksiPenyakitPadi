# System Architecture & Project Setup for `deteksi-penyakit-padi`

**Objective:** Build a full-stack expert system application named `deteksi-penyakit-padi` to diagnose rice plant diseases and provide treatment recommendations using the Fuzzy Mamdani algorithm[cite: 3].

## Tech Stack
*   **Backend:** Laravel (PHP)
*   **Frontend:** Blade Templating Engine with Tailwind CSS
*   **Database:** MySQL

---

## 1. Database Schema (MySQL / Laravel Migrations)
Create Laravel migrations and Eloquent models for the following tables based on the Entity Relationship Diagram and database design specifications[cite: 3]:

*   **User:** `id` (PK, int), `username` (varchar), `alamat` (text), `nama` (varchar), `password` (varchar)[cite: 3].
*   **Penyakit (Diseases):** `id` (PK, int), `nama` (varchar), `deskripsi` (text)[cite: 3]. Seed with 6 diseases: Hawar Daun Bakteri (P01), Blas (P02), Bercak Daun Coklat (P03), Tungro (P04), Hawar Pelepah Daun (P05), Fusarium (P06)[cite: 3].
*   **Gejala (Symptoms):** `id` (PK, int), `deskripsi` (text)[cite: 3]. Seed with 13 symptoms, G01 to G13[cite: 3].
*   **Obat (Treatments):** `id` (PK, int), `nama` (varchar), `deskripsi` (text)[cite: 3]. Seed with 8 recommendations, O01 to O08[cite: 3].
*   **Diagnosis:** `id` (PK, int), `tanggal` (date), `hasil` (text)[cite: 3].
*   **Riwayat_Diagnosis:** `id` (PK, int), `tanggal` (date), `hasil` (text), `id_petani` (FK -> User), `id_diagnosis` (FK -> Diagnosis)[cite: 3].

---

## 2. Core Logic: Fuzzy Mamdani (Laravel Backend)
Create a dedicated Service class (e.g., `FuzzyService`) to process the 4-step inference process[cite: 3].

### A. Fuzzification (Input Mapping)
The Blade frontend will send qualitative choices for symptoms. Map these to numerical crisp values in the controller[cite: 3]:
*   "Tidak ada gejala" = 0[cite: 3].
*   "Ringan" = 25[cite: 3].
*   "Sedang" = 50[cite: 3].
*   "Berat" = 85[cite: 3].

Implement functions to calculate the degree of membership for each crisp value based on the exact mathematical curves[cite: 3]:

*   **Ringan:** 
    $\mu_{ringan}(x) = 0$ jika $x \le 0$ atau $x \ge 45$[cite: 3].
    $\mu_{ringan}(x) = \frac{x}{30}$ jika $0 < x < 30$[cite: 3].
    $\mu_{ringan}(x) = \frac{45-x}{15}$ jika $30 < x < 45$[cite: 3].

*   **Sedang:** 
    $\mu_{sedang}(x) = 0$ jika $x \le 30$ atau $x \ge 60$[cite: 3].
    $\mu_{sedang}(x) = \frac{x-30}{15}$ jika $30 < x \le 45$[cite: 3].
    $\mu_{sedang}(x) = \frac{60-x}{15}$ jika $45 < x < 60$[cite: 3].

*   **Berat:** 
    $\mu_{berat}(x) = 0$ jika $x \le 45$[cite: 3].
    $\mu_{berat}(x) = \frac{x-45}{15}$ jika $45 < x \le 60$[cite: 3].
    $\mu_{berat}(x) = 1$ jika $x > 60$[cite: 3].

### B. Inference Rules (Rule Base)
Evaluate the 18 specific IF-AND-THEN rules using the minimum (MIN) operator to find the fire strength ($\alpha$) of each rule[cite: 3]. Example rules to implement[cite: 3]:
*   **R01:** IF G01 Ringan AND G02 Ringan THEN P01 Ringan[cite: 3].
*   **R02:** IF G01 Sedang AND G02 Sedang THEN P01 Sedang[cite: 3].
*   *(Implement R01 through R18 mapping all 6 diseases against their respective symptoms exactly as defined in Table 3.11)*[cite: 3].

### C. Aggregation
Aggregate the outputs of active rules using the maximum (MAX) operator to form the fuzzy area[cite: 3].
*   Formula: $\mu_{output}(z) = max(\mu_{aturan_1}(z), \mu_{aturan_2}(z), ..., \mu_{aturan_k}(z))$[cite: 3].

### D. Defuzzification
Calculate the final diagnosis value using the discrete Center of Gravity (COG) approach[cite: 3].
*   Use the predefined discrete sample points: $z = [35, 40, 45, 50, 55, 60, 70, 80]$[cite: 3].
*   Formula: $z = \frac{\sum_{i=1}^{n}\mu(z_i)\cdot z_i}{\sum_{i=1}^{n}\mu(z_i)}$[cite: 3].

---

## 3. Treatment Recommendation Logic
Map the primary diagnosis result (the disease with the highest $z$ value) to specific treatments in the database[cite: 3]:
*   **P01** $\rightarrow$ O01 (Bakterisida), O02 (Corynebacterium)[cite: 3].
*   **P02** $\rightarrow$ O03 (Fungisida Metil tiofanat / Fosdifen / Kaugamisin)[cite: 3].
*   **P03** $\rightarrow$ O04 (Fungisida Umum), O08 (Perlakuan Benih)[cite: 3].
*   **P04** $\rightarrow$ O05 (Insektisida / Pestisida)[cite: 3].
*   **P05** $\rightarrow$ O04 (Fungisida Umum), O06 (Manajemen Drainase Air)[cite: 3].
*   **P06** $\rightarrow$ O07 (Pola Tanam Jajar Legowo)[cite: 3].

---

## 4. UI/UX Design (Blade Frontend)
Structure the views as follows:
1.  **Home Page:** A minimalist landing view featuring "Mulai Diagnosis" and "Riwayat Diagnosis" action buttons[cite: 3].
2.  **Diagnosis Form:** A clean, accessible list of symptoms where users select qualitative states ("Tidak ada gejala", "Ringan", "Sedang", "Berat")[cite: 3].
3.  **Result Page:** An informative panel displaying the disease ID (e.g., P02), the confidence score percentage (Nilai Crisp), and a styled list of the specific treatment recommendations[cite: 3].
4.  **History Panel (Riwayat):** A view for users to track and retrieve their past diagnostic records[cite: 3].