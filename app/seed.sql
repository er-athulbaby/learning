INSERT INTO chapters (id, number, title) VALUES
(1,1,'Real Numbers'),(2,2,'Polynomials'),(3,3,'Pair of Linear Equations in Two Variables'),
(4,4,'Quadratic Equations'),(5,5,'Arithmetic Progressions'),(6,6,'Triangles'),
(7,7,'Coordinate Geometry'),(8,8,'Introduction to Trigonometry'),(9,9,'Some Applications of Trigonometry'),
(10,10,'Circles'),(11,11,'Areas Related to Circles'),(12,12,'Surface Areas and Volumes'),
(13,13,'Statistics'),(14,14,'Probability');

INSERT INTO submodules (chapter_id, title, sort_order) VALUES
(1,'Fundamental Theorem of Arithmetic',1),(1,'HCF and LCM by Prime Factorisation',2),(1,'Irrational Numbers',3),
(2,'Zeroes of a Polynomial',1),(2,'Zeroes and Coefficients',2),
(3,'Graphical Method',1),(3,'Substitution Method',2),(3,'Elimination Method',3),(3,'Word Problems',4),
(4,'Standard Form',1),(4,'Solving by Factorisation',2),(4,'Quadratic Formula',3),(4,'Nature of Roots',4),(4,'Word Problems',5),
(5,'nth Term',1),(5,'Sum of First n Terms',2),(5,'Word Problems',3),
(6,'Similar Figures',1),(6,'Basic Proportionality Theorem',2),(6,'Criteria for Similarity',3),
(7,'Distance Formula',1),(7,'Section Formula',2),
(8,'Trigonometric Ratios',1),(8,'Ratios of Specific Angles',2),(8,'Trigonometric Identities',3),
(9,'Heights and Distances',1),
(10,'Tangent to a Circle',1),(10,'Tangents from an External Point',2),
(11,'Sectors and Segments',1),
(12,'Surface Area of Combined Solids',1),(12,'Volume of Combined Solids',2),
(13,'Mean of Grouped Data',1),(13,'Mode of Grouped Data',2),(13,'Median of Grouped Data',3),
(14,'Theoretical Probability',1);

INSERT INTO questions (submodule_id, question_text, solution_text, steps, max_marks, source, approved, sort_order)
SELECT id, 'Solve 2x² − 7x + 3 = 0 by factorisation.',
'Split the middle term: 2x² − 6x − x + 3 = 0. Group: 2x(x − 3) − 1(x − 3) = 0, so (2x − 1)(x − 3) = 0. Hence x = 1/2 or x = 3.',
'[{"step":"Split the middle term correctly","marks":1},{"step":"Factorise into (2x − 1)(x − 3)","marks":1},{"step":"Both roots x = 1/2 and x = 3","marks":1}]',
3, 'tutor', 1, 1 FROM submodules WHERE chapter_id = 4 AND title = 'Solving by Factorisation';

INSERT INTO questions (submodule_id, question_text, solution_text, steps, max_marks, source, approved, sort_order)
SELECT id, 'Which term of the AP 7, 12, 17, 22, … is 102?',
'a = 7, d = 5. Using aₙ = a + (n − 1)d: 102 = 7 + (n − 1)5, so (n − 1) = 19 and n = 20. The 20th term is 102.',
'[{"step":"Identify a = 7 and d = 5","marks":1},{"step":"Form 102 = 7 + (n − 1)5","marks":1},{"step":"Solve n = 20","marks":1}]',
3, 'tutor', 1, 1 FROM submodules WHERE chapter_id = 5 AND title = 'nth Term';

INSERT INTO questions (submodule_id, question_text, solution_text, steps, max_marks, source, approved, sort_order)
SELECT id, 'Find the distance between A(2, −3) and B(−4, 5).',
'AB = √((−4 − 2)² + (5 + 3)²) = √(36 + 64) = √100 = 10 units.',
'[{"step":"Substitute correctly into the distance formula","marks":1},{"step":"Simplify to 10 units","marks":1}]',
2, 'tutor', 1, 1 FROM submodules WHERE chapter_id = 7 AND title = 'Distance Formula';
