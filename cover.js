// Krijon një objekt që përmban emrat e kopertinave,
// titujt e librave dhe emrat e autorëve përkatës.
const LIBRAT = {
    "koleksion_01.svg": ["Kronikë në gur", "Ismail Kadare"],
    "koleksion_02.svg": ["Prilli i thyer", "Ismail Kadare"],
    "koleksion_03.svg": ["Gjenerali i ushtrisë së vdekur", "Ismail Kadare"],
    "koleksion_04.svg": ["Lahuta e Malcis", "Gjergj Fishta"],
    "koleksion_05.svg": ["Bagëti e Bujqësi", "Naim Frashëri"],
    "koleksion_06.svg": ["The Little Prince", "Antoine de Saint-Exupéry"],
    "koleksion_07.svg": ["Harry Potter and the Philosopher's Stone", "J. K. Rowling"],
    "koleksion_08.svg": ["The Hobbit", "J. R. R. Tolkien"],
    "koleksion_09.svg": ["Pride and Prejudice", "Jane Austen"],
    "koleksion_10.svg": ["Jane Eyre", "Charlotte Brontë"],
    "koleksion_11.svg": ["Romeo and Juliet", "William Shakespeare"],
    "koleksion_12.svg": ["The Alchemist", "Paulo Coelho"],
    "koleksion_13.svg": ["Atomic Habits", "James Clear"],
    "koleksion_14.svg": ["The 7 Habits of Highly Effective People", "Stephen R. Covey"],
    "koleksion_15.svg": ["A Brief History of Time", "Stephen Hawking"],
    "koleksion_16.svg": ["The Diary of a Young Girl", "Anne Frank"],
    "koleksion_17.svg": ["Momo", "Michael Ende"],
    "koleksion_18.svg": ["Emil und die Detektive", "Erich Kästner"],
    "koleksion_19.svg": ["Pallati i ëndrrave", "Ismail Kadare"],
    "koleksion_20.svg": ["Kështjella", "Ismail Kadare"],
    "koleksion_21.svg": ["Sikur t'isha djalë", "Haki Stërmilli"],
    "koleksion_22.svg": ["Lumi i vdekur", "Jakov Xoxa"],
    "koleksion_23.svg": ["Njeriu me top", "Dritëro Agolli"],
    "koleksion_24.svg": ["Andrra e jetës", "Ndre Mjeda"],
    "koleksion_25.svg": ["Vargjet e lira", "Migjeni"],
    "koleksion_26.svg": ["To Kill a Mockingbird", "Harper Lee"],
    "koleksion_27.svg": ["1984", "George Orwell"],
    "koleksion_28.svg": ["Animal Farm", "George Orwell"],
    "koleksion_29.svg": ["The Great Gatsby", "F. Scott Fitzgerald"],
    "koleksion_30.svg": ["Wuthering Heights", "Emily Brontë"],
    "koleksion_31.svg": ["Emma", "Jane Austen"],
    "koleksion_32.svg": ["The Lion, the Witch and the Wardrobe", "C. S. Lewis"],
    "koleksion_33.svg": ["Alice's Adventures in Wonderland", "Lewis Carroll"],
    "koleksion_34.svg": ["Treasure Island", "Robert Louis Stevenson"],
    "koleksion_35.svg": ["Robinson Crusoe", "Daniel Defoe"],
    "koleksion_36.svg": ["The Adventures of Tom Sawyer", "Mark Twain"],
    "koleksion_37.svg": ["Around the World in Eighty Days", "Jules Verne"],
    "koleksion_38.svg": ["Cosmos", "Carl Sagan"],
    "koleksion_39.svg": ["The Selfish Gene", "Richard Dawkins"],
    "koleksion_40.svg": ["Long Walk to Freedom", "Nelson Mandela"],
    "koleksion_41.svg": ["Steve Jobs", "Walter Isaacson"],
    "koleksion_42.svg": ["Mindset", "Carol S. Dweck"],
    "koleksion_43.svg": ["Die Verwandlung", "Franz Kafka"],
    "koleksion_44.svg": ["Faust", "Johann Wolfgang von Goethe"],
    "koleksion_45.svg": ["Die unendliche Geschichte", "Michael Ende"],
    "koleksion_46.svg": ["Tintenherz", "Cornelia Funke"],
    "koleksion_47.svg": ["Siddhartha", "Hermann Hesse"],
    "koleksion_48.svg": ["Der Vorleser", "Bernhard Schlink"],
    "koleksion_49.svg": ["Das fliegende Klassenzimmer", "Erich Kästner"],
    "koleksion_50.svg": ["Die Leiden des jungen Werthers", "Johann Wolfgang von Goethe"],
    "koleksion_51.svg": ["Kush e solli Doruntinën", "Ismail Kadare"],
    "koleksion_52.svg": ["Persuasion", "Jane Austen"],
    "koleksion_53.svg": ["Eragon", "Christopher Paolini"],
    "koleksion_54.svg": ["The Call of the Wild", "Jack London"],
    "koleksion_55.svg": ["Don Quixote", "Miguel de Cervantes"],
    "koleksion_56.svg": ["Lulet e verës", "Naim Frashëri"],
    "koleksion_57.svg": ["On the Origin of Species", "Charles Darwin"],
    "koleksion_58.svg": ["Becoming", "Michelle Obama"],
    "koleksion_59.svg": ["How to Win Friends and Influence People", "Dale Carnegie"]
};

// Funksioni asinkron që kërkon kopertinat reale të librave
// nga shërbimi Open Library.
(async () => {

    // Përzgjedh të gjitha fotografitë në HTML
    // që kanë emrin e kopertinës "koleksion_".
    for (const img of document.querySelectorAll('img[src*="koleksion_"]')) {

        // Merr emrin e skedarit të fotografisë
        // dhe kërkon librin përkatës në objektin LIBRAT.
        const book = LIBRAT[img.getAttribute('src').split('/').pop()];

        // Nëse libri nuk gjendet në objekt, kalon te fotografia tjetër.
        if (!book) continue;

        // Krijon një çelës unik duke përdorur titullin dhe autorin.
        // Ky çelës përdoret për ruajtjen e ID-së së kopertinës.
        const key = 'cover:' + book.join('|');

        // Variabla ku do të ruhet ID-ja e kopertinës.
        let id = null;

        // Provon të marrë ID-në e kopertinës nga localStorage.
        try {
            id = localStorage.getItem(key);
        } catch (e) {
            // Nëse localStorage nuk është i disponueshëm,
            // vazhdon ekzekutimin pa ndërprerë programin.
        }

        // Nëse ID-ja nuk gjendet në localStorage,
        // kërkon kopertinën përmes Open Library.
        if (!id) {

            try {

                // Përgatit parametrat e kërkimit:
                // titullin, autorin, fushat e kërkuara dhe numrin e rezultateve.
                const q = new URLSearchParams({
                    title: book[0],
                    author: book[1],
                    fields: 'cover_i',
                    limit: 5
                });

                // Dërgon kërkesë në Open Library për të gjetur librin.
                const r = await fetch('https://openlibrary.org/search.json?' + q);

                // Kontrollon nëse kërkesa është kryer me sukses.
                if (!r.ok) continue;

                // Merr rezultatet nga përgjigjja JSON
                // dhe gjen librin e parë që ka kopertinë.
                const found = (await r.json()).docs.find(d => d.cover_i);

                // Prit 400 milisekonda para se të vazhdojë me kërkesën tjetër.
                await new Promise(ok => setTimeout(ok, 400));

                // Nëse nuk gjendet kopertinë, kalon te libri tjetër.
                if (!found) continue;

                // Merr ID-në e kopertinës së gjetur.
                id = found.cover_i;

                // Ruajnë ID-në në localStorage për përdorim të ardhshëm.
                try {
                    localStorage.setItem(key, id);
                } catch (e) {
                    // Nëse ruajtja dështon, programi vazhdon normalisht.
                }

            } catch (e) {

                // Në rast gabimi gjatë kërkimit,
                // kalon te fotografia tjetër.
                continue;
            }
        }

        // Krijon një objekt të ri Image për të ngarkuar kopertinën reale.
        const real = new Image();

        // Kur fotografia ngarkohet me sukses, kontrollon madhësinë e saj.
        real.onload = () => {

            // Nëse fotografia është e vlefshme,
            // zëvendëson kopertinën ekzistuese me kopertinën reale.
            if (real.width > 1) img.src = real.src;
        };

        // Vendos adresën e kopertinës reale në Open Library.
        // ID-ja përcakton se cila kopertinë do të shfaqet.
        real.src = 'https://covers.openlibrary.org/b/id/' + id + '-L.jpg?default=false';

    }

})(); // Përfundon dhe ekzekuton funksionin asinkron.
