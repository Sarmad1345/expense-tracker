# Deploy Guide: Render (free) + Neon Postgres (free)

Yeh guide aapko step by step batayegi ke Expense Tracker app ko **bilkul free** kaise online karna hai:

- **App** → Render ki free web service par (Docker ke zariye)
- **Database** → Neon ka free Postgres (Render ka apna free Postgres kuch din baad expire ho jata hai, isliye Neon use kar rahe hain)

> **Zaroori:** Free plans ki limits waqt ke saath badalti rehti hain. Deploy se pehle Render (https://render.com/pricing) aur Neon (https://neon.tech/pricing) ki websites par current free-tier limits zaroor check kar lein.

---

## Step 0: Project mein kya files hain

| File | Kaam |
|---|---|
| `Dockerfile` | App ka Docker image banata hai (Composer → Vite build → PHP 8.4 + nginx) |
| `docker/entrypoint.sh` | Container start hone par caches banata hai, migrations chalata hai, nginx + php-fpm start karta hai |
| `docker/nginx/`, `docker/php/` | nginx, php-fpm aur opcache ki settings |
| `render.yaml` | Render Blueprint (Render ko batata hai service kaise banani hai) |
| `.dockerignore` | Faltu files (node_modules, vendor, .env waghera) image mein nahi jaati |

---

## Step 1: Code GitHub par daalna

1. https://github.com/new par jayein aur nayi repo banayein, misal ke taur par `expense-tracker`.
   - **Private** ya **Public** dono chal jayengi (Render private repo bhi parh leta hai).
   - "Add a README" / ".gitignore" wagera **tick na karein** (repo khaali honi chahiye).

2. Apne project folder mein (WSL terminal) yeh commands chalayein:

```bash
cd ~/projects/expense-tracker

# check karein ke .env commit nahi ho rahi (yeh .gitignore mein hai)
git status

git add .
git commit -m "Initial commit: expense tracker + Render deploy setup"
git branch -M main
git remote add origin https://github.com/APNA-USERNAME/expense-tracker.git
git push -u origin main
```

> `APNA-USERNAME` ki jagah apna GitHub username likhein. Agar password maange to GitHub ka **Personal Access Token** use karein (normal password nahi chalta), ya `gh auth login` kar lein.

> **Kabhi bhi `.env` file GitHub par push na karein.** Is mein aapki secret keys hoti hain.

---

## Step 2: Neon par free Postgres database banana

1. https://neon.tech par jayein → **Sign up** (GitHub se login sab se aasaan hai).
2. **New Project** banayein:
   - Project name: `expense-tracker`
   - Postgres version: default (latest) theek hai
   - **Region: AWS Asia Pacific (Singapore)** select karein — Render bhi Singapore mein hoga, is se app fast chalegi.
3. Project banne ke baad **Dashboard → Connect** (ya "Connection Details") par jayein.
4. Wahan **"Connection pooling"** ka toggle hoga:
   - **Pooling OFF (direct connection)** wali string copy karein. Is mein host kuch aisa hoga: `ep-xxxx-123456.ap-southeast-1.aws.neon.tech` (beech mein `-pooler` **nahi** hona chahiye).
   - Wajah: Hamara app har deploy par `php artisan migrate` chalata hai, aur migrations ke liye direct connection zyada reliable hai. Is chhoti app ke liye direct connection hi kaafi hai.
5. Connection string kuch aisi dikhegi:

```
postgresql://neondb_owner:AbC123xyz@ep-cool-name-123456.ap-southeast-1.aws.neon.tech/neondb?sslmode=require
```

   - Aakhir mein `?sslmode=require` **zaroor** hona chahiye. Agar Neon ne `&channel_binding=require` bhi lagaya hai to woh bhi theek hai, rehne dein.
   - Is string ko kahin safe jagah save kar lein — yeh aapka `DB_URL` hai. Isay kisi ke saath share na karein.

---

## Step 3: APP_KEY generate karna

Laravel ko ek secret key chahiye. Apne project folder mein chalayein:

```bash
cd ~/projects/expense-tracker
php artisan key:generate --show
```

Output kuch aisa aayega:

```
base64:Qk1v9k3l0a8t...pura-lamba-string...=
```

Yeh **poori line** (`base64:` samait) copy kar lein. Yeh aapka `APP_KEY` hai.

> `--show` sirf key dikhata hai, aapki local `.env` change nahi karta.
> Yeh key ek dafa set karne ke baad **mat badlein**, warna sab users logout ho jayenge.

---

## Step 4: Render par deploy karna

### Tareeqa A: Blueprint (aasaan — `render.yaml` use karta hai)

1. https://render.com par **Sign up** karein (GitHub se login karein).
2. Dashboard mein **New + → Blueprint** par click karein.
3. Apni GitHub repo `expense-tracker` connect/select karein. (Agar repo list mein nahi aa rahi to "Configure GitHub App" se Render ko us repo ki access dein.)
4. Render `render.yaml` parh lega aur ek web service `expense-tracker` dikhayega (plan: **Free**, region: **Singapore**).
5. Yeh 3 values aap se maangega (kyunke yeh secret hain):

| Key | Value |
|---|---|
| `APP_KEY` | Step 3 wali `base64:...` key |
| `DB_URL` | Step 2 wali Neon connection string (`...?sslmode=require`) |
| `APP_URL` | Abhi ke liye `https://expense-tracker.onrender.com` likh dein (neeche dekhein) |

6. **Apply / Deploy** dabayein. Pehla build 5–10 minute le sakta hai (Docker image ban rahi hoti hai).
7. Deploy hone ke baad Render aapko URL dega, jaise `https://expense-tracker-abcd.onrender.com`.
   - Agar yeh URL `APP_URL` se alag hai to: Service → **Environment** → `APP_URL` ko exact is URL par set karein (**https** ke saath, aakhir mein `/` ke baghair) → **Save Changes**. Render khud dobara deploy kar dega.

### Tareeqa B: Manual (agar Blueprint use nahi karna)

1. **New + → Web Service** → apni repo select karein.
2. Settings:
   - **Language / Runtime:** Docker
   - **Region:** Singapore
   - **Instance Type:** Free
   - **Health Check Path:** `/up` (Advanced section mein)
3. **Environment Variables** mein yeh sab add karein:

```
APP_NAME=Expense Tracker
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...            (Step 3)
APP_URL=https://<aapki-service>.onrender.com
DB_CONNECTION=pgsql
DB_URL=postgresql://...?sslmode=require   (Step 2)
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
LOG_LEVEL=info
```

4. **Create Web Service** dabayein.

### Deploy ke baad check karein

- `https://<aapki-service>.onrender.com/up` kholein → "Application up" type ka page aana chahiye.
- Homepage kholein, register karein, login karein, ek expense add kar ke dekhein.

> Database tables khud ban jati hain: container har start par `php artisan migrate --force` chalata hai.

---

## Step 5: Free tier ki baatein (zaroor parhein)

- **Sleep:** Agar ~15 minute tak koi visit na kare to free service **so jaati hai**. Agli visit par app jagne mein **30–60 second** lag sakte hain. Yeh normal hai, error nahi.
- **Free hours:** Render free web services ko har mahine limited free instance hours milte hain (abhi tak ~750 ghante/mahina — ek service ke liye kaafi). Current limit Render ki website par check karein.
- **Neon free:** Neon ka database bhi idle hone par "suspend" ho jata hai aur pehli query par khud jag jata hai (thoda delay). Storage aur compute ki limit hoti hai — chhoti personal app ke liye kaafi hai. Current limits Neon ki site par check karein.
- **Files save nahi hoti:** Free service ki disk temporary hai — har deploy/restart par `storage/` ki files mit jati hain. Is app ka sara data Neon database mein hai, isliye koi masla nahi.
- **RAM:** Free instance par 512 MB RAM hai; php-fpm ko isi hisaab se chhota rakha gaya hai.

### Logs kaise dekhein

Render Dashboard → apni service → **Logs** tab. Yahan:
- migrations ka output,
- nginx ki requests,
- Laravel ke errors (kyunke `LOG_CHANNEL=stderr` hai)

sab nazar aayenge.

### Naya code kaise deploy karein (redeploy)

Bas code change kar ke GitHub par push karein:

```bash
git add .
git commit -m "kuch change kiya"
git push
```

Render khud naya build bana ke deploy kar dega (`autoDeploy: true`). Manually karna ho to: Service → **Manual Deploy → Deploy latest commit**.

---

## Step 6: Troubleshooting (masle aur hal)

### "500 Server Error" aa raha hai
1. **Logs** tab kholein aur laal error parhein.
2. `APP_KEY` check karein — `base64:` ke saath poori key honi chahiye. Agar key missing hai to container start hi nahi hoga aur log mein likha hoga: `APP_KEY is not set`.
3. `DB_URL` check karein — password sahi hai? `?sslmode=require` laga hai?
4. Environment variable change karne ke baad **Save Changes** zaroor dabayein (is se redeploy hota hai — caches dobara bante hain).
5. Wajah dhoondni ho to thodi der ke liye `APP_DEBUG=true` kar ke page dekhein, phir **wapas `false`** kar dein (true rakhna khatarnak hai, secrets dikh sakte hain).

### Page khulta hai lekin design (CSS/JS) nahi aa raha, ya "Mixed content" error / links `http://` ban rahe hain
- `APP_URL` **https://** se shuru hona chahiye aur exact Render wala URL hona chahiye.
- Change ke baad Save → redeploy hone dein.

### Login ke baad wapas login page par aa jata hai / "419 Page Expired"
- `APP_URL` sahi aur https hona chahiye, `SESSION_SECURE_COOKIE=true` aur `SESSION_DRIVER=database` set hon.
- Browser ki cookies clear kar ke dobara try karein.

### Migrations fail ho rahi hain (log mein `SQLSTATE` / `could not connect` / `SSL` error)
- `DB_URL` ke aakhir mein `?sslmode=require` lagayein.
- Neon ki **direct** (non-pooled, host mein `-pooler` nahi) string use karein.
- Neon dashboard mein check karein ke project/branch active hai aur password reset to nahi hua.
- Entrypoint 5 dafa retry karta hai (Neon ke jagne ka intezar); phir bhi fail ho to container band ho jayega aur Render deploy ko "failed" dikhayega.

### Build fail ho raha hai
- Render Logs mein dekhein kis step par fail hua (`npm run build` ya `composer install`).
- Local par check karne ke liye (agar Docker installed hai):

```bash
docker build -t expense-tracker .
```

### "Deploy" bohat der se "In progress" hai
- Pehla Docker build lamba hota hai (5–10 min). Agar health check (`/up`) fail ho raha ho to logs mein entrypoint ka error dekhein (zyada tar `APP_KEY` ya `DB_URL`).

---

## Local par Docker image test karna (optional)

Agar aapke paas Docker hai:

```bash
docker build -t expense-tracker .
docker run --rm -p 8080:10000 \
  -e APP_KEY="base64:...apni-key..." \
  -e APP_URL="http://localhost:8080" \
  -e DB_CONNECTION=pgsql \
  -e DB_URL="postgresql://...neon-string...?sslmode=require" \
  -e SESSION_DRIVER=database -e CACHE_STORE=database -e QUEUE_CONNECTION=sync \
  expense-tracker
```

Phir browser mein `http://localhost:8080` kholein.
