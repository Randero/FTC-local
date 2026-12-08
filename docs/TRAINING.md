# Training the nurses from another town

You teach by video call. The nurses sign in to a **practice copy** of the clinic from their own phone or computer, and click along while you guide them. The practice copy has made-up students only, so nobody can damage or see real data.

## What you need
| You (trainer) | Each nurse |
| --- | --- |
| The clinic computer (or any PC with the system) switched on, with internet | A phone, tablet or computer with Chrome or Edge, and internet |
| A video-call app: **Google Meet**, **Zoom** or **WhatsApp video** (screen sharing) | The same video-call app, and the address and password you send |
| A one-time install of the free tunnel program (below) | Nothing to install |

## One-time preparation (about 5 minutes)
1. Open **Windows PowerShell** and run:
   ```
   winget install --id Cloudflare.cloudflared
   ```
   Close and reopen the PowerShell window afterwards. (If `winget` is not available, download "cloudflared" for Windows from Cloudflare's website and install it.)
2. Check the system itself works on your PC: double-click the **School Clinic** icon and sign in.
3. Turn Xdebug off (see the README, "Speed tips"). Several nurses clicking at once is much smoother without it.

## Starting a training session
1. Double-click **`scripts\training.bat`**. A window opens and, the first time, builds the practice data (a few minutes). Later starts take seconds.
2. When it is ready the window shows a **public address** (it ends in `trycloudflare.com/login`), a list of practice accounts and a password. The address is copied to your clipboard.
3. Paste the address and the password into your video-call chat or WhatsApp group.
4. Keep the window **open** for the whole session. Press **Enter** in it when the training is over: the address stops working immediately.

A new address is created every time, so an old address never gives access later.

## What the nurses see
They open the address and get the normal sign-in page with an orange **TRAINING SYSTEM, practice data only** badge on every screen. They sign in with the account you give them, for example `nurse@clinic.local`, and everything they click is real: patients, visits, laboratory, pharmacy, reports, printing.

You can give different nurses different roles, so they see what each person sees:
| Account | Use it to teach |
| --- | --- |
| `nurse@clinic.local` | Sign in a student, triage, consultation, lab orders, excuse slips, sick bay |
| `doctor@clinic.local` | Consultations, prescriptions, referrals |
| `lab@clinic.local` | The laboratory queue and entering results |
| `pharmacy@clinic.local` | Dispensing, stock, expiry |
| `records@clinic.local` | Registering and importing students |
| `trainer@clinic.local` | Everything, plus settings, staff accounts and backups. Keep this one for yourself |

## A 90-minute session plan
| Time | Topic | Practice (each nurse does it) |
| --- | --- | --- |
| 0:00 | Sign in, the menu, dark and light mode, the bell, search | Sign in; find a student with the search box |
| 0:10 | **A student arrives**: sign in a student, the queue | Sign in any student as routine, then another as urgent; watch the queue order |
| 0:25 | **Triage and vitals**: age warnings (red numbers), trend chart | Record a temperature of 39.5 and see the warning |
| 0:35 | **Consultation**: SOAP note, diagnosis, treatment, outcome | Complete a malaria visit start to finish |
| 0:50 | **Medical alerts**: the red banner for allergies; prescriptions and the allergy check | Prescribe penicillin to the demo student who is allergic and read the warning |
| 1:00 | **Laboratory**: order a test, enter a result, read the flags | Order Malaria RDT, switch to `lab@clinic.local`, enter Positive |
| 1:10 | **Printing**: excuse slip, referral letter, lab report; the QR code | Print a slip and scan its QR code with a phone |
| 1:20 | **Reports** and **backups**; what to do when the power fails | Open the daily register; point out the paper downtime forms |
| 1:30 | Questions | |

Tip: let the nurses do the clicking and you talk them through it. People remember what they did, not what they watched.

## Resetting between sessions
Double-click **`scripts\training-reset.bat`** to throw away everything the nurses entered and start again with fresh practice data. It only ever resets the practice database (`school_clinic_training`). The real clinic data is never touched.

## If something goes wrong
| Problem | What to do |
| --- | --- |
| "No tunnel program found" | Run the one-time `winget install` step above, then start again |
| Nurses cannot open the address | Check your PC has internet and the training window is still open; start it again for a new address |
| The page loads but is slow | Turn Xdebug off, close other programs, and ask nurses to avoid pressing buttons twice |
| A nurse is locked out | Five wrong passwords lock an account for 15 minutes. Use another practice account, or reset with `training-reset.bat` |
| The address stops working in the middle | Free tunnels sometimes drop. Press Enter, start `training.bat` again and send the new address |

## Safety rules
- Use the practice copy for training, never the real clinic computer's sign-in page.
- Never type a real student's details into the practice copy.
- Send the address and password only to the nurses in the session, and close the window afterwards.
- Real staff accounts and passwords are separate and are never shown on the training screen.

## When training will be regular
The free tunnel is perfect for a few sessions. If you will train often or want nurses to practise on their own at any time, ask for the practice copy to be hosted on a small cloud server with a permanent address. That is an easy next step, because the practice copy is already a separate installation.
