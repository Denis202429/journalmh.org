@echo off
rem ============================================================
rem  graphify_setup.bat - project map (Graphify) in one file
rem    * checks/installs graphify (pip --user)
rem    * creates .graphifyignore
rem    * appends the "graph map" rules block to .clinerules
rem    * builds the map and prints its metrics
rem
rem  Usage (copy this file into the root of a project, then run):
rem    graphify_setup.bat            interactive
rem    graphify_setup.bat --yes      auto-install graphify if missing
rem    graphify_setup.bat --quiet    no pause at the end (for scripts)
rem
rem  NOTE: this file is ASCII-only on purpose. Russian templates are
rem  stored as base64 and unpacked with PowerShell (see the generator
rem  tools\_graphify_setup_gen.py).
rem ============================================================
chcp 65001 >nul
setlocal enabledelayedexpansion
cd /d "%~dp0"

set "AUTO="
set "QUIET="
:parse
if "%~1"=="" goto parsed
if /i "%~1"=="--yes" set "AUTO=1"
if /i "%~1"=="--quiet" set "QUIET=1"
shift
goto parse
:parsed

rem ---------- payloads (base64, unpacked below) ----------
set "IGNORE_B64=IyBHcmFwaGlmeTog0YfRgtC+INC90LUg0YHQutCw0L3QuNGA0L7QstCw0YLRjCAo0YHQuNC90YLQsNC60YHQuNGBIC5naXRpZ25vcmUpLiDQkNC00LDQv9GC0LjRgNGD0LnRgtC1INC/0L7QtCDRgdCy0L7QuSDRgdGC0LXQui4KCiMg0L7QutGA0YPQttC10L3QuNGPINC4INC30LDQstC40YHQuNC80L7RgdGC0LgKdmVudi8KLnZlbnYvCmVudi8Kbm9kZV9tb2R1bGVzLwpfX3B5Y2FjaGVfXy8KKi5lZ2ctaW5mby8KLnB5dGVzdF9jYWNoZS8KLm15cHlfY2FjaGUvCi5ydWZmX2NhY2hlLwoKIyDRgdCx0L7RgNC60LAg0Lgg0LrRjdGI0LgKYnVpbGQvCmRpc3QvCm91dC8KdGFyZ2V0Lwpjb3ZlcmFnZS8KLmNhY2hlLwptb2RlbHNfY2FjaGUvCmdyYXBoaWZ5LW91dC8KCiMg0LTQsNC90L3Ri9C1INC4INGB0LPQtdC90LXRgNC40YDQvtCy0LDQvdC90YvQtSDQsNGA0YLQtdGE0LDQutGC0YsKZGF0YS8KZGF0YXNldHMvCiouY3N2CioudHN2CioucGFycXVldAoqLmpzb25sCioudG14CioueG1sCiouemlwCioudGFyLmd6CioucGRmCiouc3FsaXRlCiouZGIKCiMg0YDQtdC00LDQutGC0L7RgNGLINC4INCe0KEKLmdpdC8KLmlkZWEvCi52c2NvZGUvCi5EU19TdG9yZQpUaHVtYnMuZGIK"
set "RULES_B64=PCEtLSBncmFwaGlmeTpydWxlcyB2MSAo0LLRgdGC0LDQstC70LXQvdC+IGdyYXBoaWZ5X3NldHVwLmJhdDsg0YPQtNCw0LvQuNGC0LUg0YHRgtGA0L7QutGDLCDRh9GC0L7QsdGLINCy0YHRgtCw0LLQuNGC0Ywg0LfQsNC90L7QstC+KSAtLT4KCiMjINCa0LDRgNGC0LAg0L/RgNC+0LXQutGC0LAgKEdyYXBoaWZ5KQoK0J/RgNC+0LXQutGCINGB0L3QsNCx0LbRkdC9INC60LDRgNGC0L7QuSDQutC+0LTQsDogYGdyYXBoaWZ5LW91dFxncmFwaC5qc29uYCAo0LPRgNCw0YQpLCBgZ3JhcGhpZnktb3V0XEdSQVBIX1JFUE9SVC5tZGAKKNC+0YLRh9GR0YIpLCBgZ3JhcGhpZnktb3V0XGdyYXBoLmh0bWxgICjQstC40LfRg9Cw0LvQuNC30LDRhtC40Y8pLiDQmtCw0YDRgtCwINGB0YLRgNC+0LjRgtGB0Y8g0LvQvtC60LDQu9GM0L3Qviwg0LHQtdC3IExMTToKYGdyYXBoaWZ5IHVwZGF0ZSAuYCAo0L/QvtGB0LvQtSDQv9GA0LDQstC+0Log0LrQvtC00LAg4oCUINC+0LHRj9C30LDRgtC10LvRjNC90L4pLgoKIyMjINCf0L7RgNGP0LTQvtC6INGA0LDQsdC+0YLRiyDRgSDQutC+0LTQvtC8ICjQvtCx0Y/Qt9Cw0YLQtdC70YzQvdGL0LksINC90LUg0L/RgNC+0L/Rg9GB0LrQsNGC0YwpCgoxLiDQn9CV0KDQktCr0Jwg0JTQldCZ0KHQotCS0JjQldCcINC90LAg0LvRjtCx0L7QuSDQstC+0L/RgNC+0YEg0L/RgNC+INC60L7QtCDigJQg0LfQsNC/0YDQvtGBINC6INCz0YDQsNGE0YM6CiAgIC0gYGdyYXBoaWZ5IHF1ZXJ5ICI80YLQvtC60LXQvdGLINC40Lcg0LrQvtC00LA+ImAg4oCUINGH0YLQviDRgdCy0Y/Qt9Cw0L3QviDRgSDRgtC10LzQvtC5IChCRlM7IGAtLWRmc2Ag0LTQu9GPINGG0LXQv9C+0YfQtdC6KTsKICAgLSBgZ3JhcGhpZnkgcGF0aCAiQSIgIkIiYCDigJQg0LrQsNC6INGB0LLRj9C30LDQvdGLINC00LLQsCDRg9C30LvQsCAoYC0tdW5kaXJlY3RlZGAsINC10YHQu9C4INC/0YPRgtC4INC90LXRgik7CiAgIC0gYGdyYXBoaWZ5IGV4cGxhaW4gIjzRhNCw0LnQu3zRhNGD0L3QutGG0LjRj3zQutC70LDRgdGBPiJgIOKAlCDRh9GC0L4g0Y3RgtC+INC4INGBINC60LXQvCDRgdCy0Y/Qt9Cw0L3Qvi4KMi4g0KfQuNGC0LDQuSDQuNGB0YXQvtC00L3QuNC60Lgg0KLQntCb0KzQmtCeINGC0LUsINC60L7RgtC+0YDRi9C1INGD0LrQsNC30LDQuyDQs9GA0LDRhCAo0YTQsNC50LsgKyDRgdGC0YDQvtC60LApLCDQuNC70Lgg0YLQtSwg0YfRgtC+INC90YPQttC90YsKICAg0LTQu9GPINC60L7QvdC60YDQtdGC0L3QvtC5INC/0YDQsNCy0LrQuC/QvtGC0LvQsNC00LrQuC4g0JzQsNGB0YHQvtCy0L7QtSDRh9GC0LXQvdC40LUg0YTQsNC50LvQvtCyINCx0LXQtyDQt9Cw0L/RgNC+0YHQsCDQuiDQs9GA0LDRhNGDINCX0JDQn9Cg0JXQqdCV0J3Qni4KMy4g0JrQstC+0YLQsDog0L3QsCDQvtC00LjQvSDQstC+0L/RgNC+0YEg4oCUINC90LUg0LHQvtC70LXQtSDQvtC00L3QvtCz0L4g0LfQsNC/0YDQvtGB0LAg0Log0LPRgNCw0YTRgyDQuCDQvdC1INCx0L7Qu9C10LUgM+KAkzUg0YTQsNC50LvQvtCyINGH0YLQtdC90LjRjy4KICAg0JXRgdC70Lgg0L3Rg9C20L3QviDQsdC+0LvRjNGI0LUg4oCUINGB0L3QsNGH0LDQu9CwINC+0LHRitGP0YHQvdC4LCDRh9C10LPQviDQvdC1INGF0LLQsNGC0LjQu9C+INCyINCz0YDQsNGE0LUuCjQuINCk0L7RgNC80YPQu9C40YDRg9C5INC30LDQv9GA0L7RgdGLINGC0L7QutC10L3QsNC80Lgg0LjQtyDQutC+0LTQsCAoQVNDSUkt0LjQvNC10L3QsCDRhNGD0L3QutGG0LjQuS/QvNC+0LTRg9C70LXQuSkuINCf0YDQuCAwINGB0L7QstC/0LDQtNC10L3QuNC5CiAgINGB0LzQtdC90Lgg0YLQtdGA0LzQuNC90YssINCwINC90LUg0LTQtdC70LDQuSDQstGL0LLQvtC0IMKr0LIg0L/RgNC+0LXQutGC0LUg0Y3RgtC+0LPQviDQvdC10YLCuy4KNS4gYGdyYXBoaWZ5LW91dFxHUkFQSF9SRVBPUlQubWRgINGH0LjRgtCw0Lkg0YLQvtC70YzQutC+INC00LvRjyDQvtCx0LfQvtGA0LAg0LDRgNGF0LjRgtC10LrRgtGD0YDRiyDQuNC70Lgg0LrQvtCz0LTQsAogICBgcXVlcnkvcGF0aC9leHBsYWluYCDQvdC1INC00LDQu9C4INC60L7QvdGC0LXQutGB0YLQsC4KNi4g0J/QvtGB0LvQtSDQv9GA0LDQstC+0Log0LrQvtC00LAg0LfQsNC/0YPRgdC60LDQuSBgZ3JhcGhpZnkgdXBkYXRlIC5gICjQv9C+0YHQu9C1INGD0LTQsNC70LXQvdC40Y8v0L/QtdGA0LXQuNC80LXQvdC+0LLQsNC90LjRjyDRhNCw0LnQu9C+0LIg4oCUCiAgIGBncmFwaGlmeSB1cGRhdGUgLiAtLWZvcmNlYCksINGH0YLQvtCx0Ysg0LrQsNGA0YLQsCDQvdC1INGD0YHRgtCw0YDQtdCy0LDQu9CwLgo3LiDQldGB0LvQuCBgZ3JhcGhpZnktb3V0XGdyYXBoLmpzb25gINC+0YLRgdGD0YLRgdGC0LLRg9C10YIg4oCUINGB0L3QsNGH0LDQu9CwIGBncmFwaGlmeSB1cGRhdGUgLmAsINC/0L7RgtC+0Lwg0YDQsNCx0L7RgtCwLgoK0J/RgNC+0LLQtdGA0LrQsCDRgdC+0LHQu9GO0LTQtdC90LjRjzog0LXRgdC70Lgg0YDQsNCx0L7RgtCwINC90LDRh9Cw0LvQsNGB0Ywg0YEg0YfRgtC10L3QuNGPINGE0LDQudC70L7Qsiwg0LAg0L3QtSDRgSDQt9Cw0L/RgNC+0YHQsCDQuiDQs9GA0LDRhNGDLArQv9GA0LDQstC40LvQviDQvdCw0YDRg9GI0LXQvdC+IOKAlCDQvdCw0YfQvdC40YLQtSDRgSBgZ3JhcGhpZnkgcXVlcnlgLgo="

echo [1/6] project: %CD%

rem ---------- find graphify ----------
set "GF="
for /f "delims=" %%W in ('where graphify 2^>nul') do if not defined GF set "GF=%%W"
if not defined GF (
  for /d %%D in ("%APPDATA%\Python\Python3*") do (
    if exist "%%~fD\Scripts\graphify.exe" if not defined GF set "GF=%%~fD\Scripts\graphify.exe"
  )
)
if not defined GF (
  for /d %%D in ("%LOCALAPPDATA%\Programs\Python\Python3*") do (
    if exist "%%~fD\Scripts\graphify.exe" if not defined GF set "GF=%%~fD\Scripts\graphify.exe"
  )
)
if defined GF goto have_gf

echo   graphify not found in PATH.
set "PY="
for /f "delims=" %%W in ('where python 2^>nul') do if not defined PY set "PY=%%W"
if not defined PY (
  echo   ERROR: python not found. Install Python, then run:
  echo          python -m pip install --user graphifyy
  goto fail
)
if not defined AUTO (
  set "ANS="
  set /p "ANS=  Install graphifyy now (pip --user)? [y/N] "
  if /i not "!ANS!"=="y" goto fail
)
echo   installing graphifyy ...
"%PY%" -m pip install --user graphifyy
for /d %%D in ("%APPDATA%\Python\Python3*") do (
  if exist "%%~fD\Scripts\graphify.exe" if not defined GF set "GF=%%~fD\Scripts\graphify.exe"
)
if not defined GF (
  echo   ERROR: graphify still not visible. Re-open the terminal or add Scripts to PATH.
  goto fail
)
:have_gf
echo   graphify: %GF%

rem ---------- .graphifyignore ----------
if exist ".graphifyignore" (
  echo [2/6] .graphifyignore already exists - kept as is.
) else (
  echo [2/6] creating .graphifyignore
  set "OPATH=%CD%\.graphifyignore"
  powershell -NoProfile -ExecutionPolicy Bypass -Command "[IO.File]::WriteAllText($env:OPATH, [Text.Encoding]::UTF8.GetString([Convert]::FromBase64String($env:IGNORE_B64)))"
  if errorlevel 1 echo   WARNING: could not write .graphifyignore
)

rem ---------- .clinerules ----------
if not exist ".clinerules" goto write_rules
findstr /c:"graphify:rules" ".clinerules" >nul 2>&1
if not errorlevel 1 (
  echo [3/6] .clinerules already has the graphify rules block - skipped.
  goto after_rules
)
echo.>> ".clinerules"
:write_rules
echo [3/6] writing the graphify rules block into .clinerules
set "RPATH=%CD%\.graphify_rules.tmp"
powershell -NoProfile -ExecutionPolicy Bypass -Command "[IO.File]::WriteAllText($env:RPATH, [Text.Encoding]::UTF8.GetString([Convert]::FromBase64String($env:RULES_B64)))"
type "%RPATH%" >> ".clinerules"
del "%RPATH%" >nul 2>&1
:after_rules

rem ---------- build the map ----------
echo [4/6] building the map: graphify update .
"%GF%" update .
if errorlevel 1 (
  echo   WARNING: graphify update returned an error. Try: graphify update . --force
)

echo [5/6] artifacts:
if exist "graphify-out\graph.json"      (echo   OK      graphify-out\graph.json) else (echo   MISSING graphify-out\graph.json)
if exist "graphify-out\GRAPH_REPORT.md" (echo   OK      graphify-out\GRAPH_REPORT.md) else (echo   MISSING graphify-out\GRAPH_REPORT.md)
if exist "graphify-out\graph.html"      (echo   OK      graphify-out\graph.html) else (echo   OPTIONAL graphify-out\graph.html)

echo [6/6] map metrics:
if exist "graphify-out\GRAPH_REPORT.md" findstr /c:"edges" "graphify-out\GRAPH_REPORT.md"

echo.
echo Done. The Cline rules block is in .clinerules (marker: graphify:rules).
echo Keep the map fresh after code edits: graphify update .
goto end

:fail
echo.
echo Setup did not finish. Nothing else was changed.
if not defined QUIET pause
exit /b 1

:end
if not defined QUIET pause
exit /b 0
